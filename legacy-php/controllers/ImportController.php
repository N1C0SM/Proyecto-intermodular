<?php

require_once __DIR__ . "/BaseController.php";
require_once __DIR__ . "/../config/conn.php";

class ImportController extends BaseController
{
    private mysqli $conn;

    public function __construct(?mysqli $conn = null)
    {
        if ($conn !== null) {
            $this->conn = $conn;
        } else {
            global $conn;
            $this->conn = $conn;
        }
    }

    public static function getSeverity(float $score): string
    {
        if ($score == 0.0) return "None";
        if ($score <= 3.9) return "Low";
        if ($score <= 6.9) return "Medium";
        if ($score <= 8.9) return "High";
        return "Critical";
    }

    public static function validateDateValue($value): bool
    {
        if ($value === null || $value === "") return true;
        if (!is_string($value)) return false;

        $formats = [
            "Y-m-d",
            "Y-m-d H:i:s",
            "Y-m-d\TH:i:s",
            "Y-m-d\TH:i:sP"
        ];

        foreach ($formats as $format) {
            $date = DateTime::createFromFormat("!" . $format, $value);
            if ($date && $date->format($format) === $value) {
                return true;
            }
        }

        return false;
    }

    public static function normalizeDate($value): ?string
    {
        if ($value === null || $value === "") return null;

        try {
            return (new DateTime($value))->format("Y-m-d H:i:s");
        } catch (Exception $exception) {
            return null;
        }
    }

    public static function validateVulnerability(array $item, int $position): array
    {
        $errors = [];

        $requiredFields = [
            "id",
            "title",
            "description",
            "type",
            "source",
            "version",
            "score",
            "evaluated_by"
        ];

        foreach ($requiredFields as $field) {
            if (!array_key_exists($field, $item) || $item[$field] === "") {
                $errors[] = "Falta el campo obligatorio: {$field}";
            }
        }

        if (isset($item["id"]) && (!filter_var($item["id"], FILTER_VALIDATE_INT) || (int) $item["id"] <= 0)) {
            $errors[] = "El ID debe ser un número entero positivo.";
        }

        $lengthLimits = [
            "title" => 255,
            "type" => 100,
            "source" => 100,
            "version" => 5,
            "evaluated_by" => 20
        ];

        foreach ($lengthLimits as $field => $limit) {
            if (isset($item[$field]) && (!is_string($item[$field]) || mb_strlen($item[$field]) > $limit)) {
                $errors[] = "El campo {$field} supera el límite de {$limit} caracteres.";
            }
        }

        if (isset($item["description"]) && !is_string($item["description"])) {
            $errors[] = "La descripción debe ser texto.";
        }

        if (isset($item["version"]) && !in_array($item["version"], ["3.1", "4.0"], true)) {
            $errors[] = "La versión CVSS debe ser 3.1 o 4.0.";
        }

        if (isset($item["score"])) {
            if (!is_numeric($item["score"]) || !is_finite((float) $item["score"]) || (float) $item["score"] < 0 || (float) $item["score"] > 10) {
                $errors[] = "La puntuación CVSS debe estar entre 0 y 10.";
            }
        }

        if (array_key_exists("published_date", $item) && !self::validateDateValue($item["published_date"])) {
            $errors[] = "La fecha de publicación no tiene un formato válido.";
        }

        return $errors;
    }

    public function index(): void
    {
        $this->startSession();

        $successMessage = "";
        $errorMessage = "";
        $importErrors = [];
        $importedCount = 0;

        if ($this->isPost()) {
            if (!isset($_FILES["json_file"]) || $_FILES["json_file"]["error"] !== UPLOAD_ERR_OK) {
                $errorMessage = "No se ha podido subir el archivo.";
            } else {
                $file = $_FILES["json_file"];

                if (strtolower(pathinfo($file["name"], PATHINFO_EXTENSION)) !== "json") {
                    $errorMessage = "Solo se permiten archivos JSON.";
                } elseif ($file["size"] > 5 * 1024 * 1024) {
                    $errorMessage = "El archivo no puede superar los 5 MB.";
                } else {
                    $jsonContent = file_get_contents($file["tmp_name"]);
                    $data = json_decode($jsonContent, true);

                    if (json_last_error() !== JSON_ERROR_NONE) {
                        $errorMessage = "El archivo JSON no tiene un formato válido.";
                    } else {
                        // Admite un array directamente o un objeto con "vulnerabilities".
                        if (isset($data["vulnerabilities"]) && is_array($data["vulnerabilities"])) {
                            $data = $data["vulnerabilities"];
                        }

                        if (!is_array($data) || empty($data) || array_keys($data) !== range(0, count($data) - 1)) {
                            $errorMessage = "El JSON debe contener una lista de vulnerabilidades.";
                        } else {
                            $validatedItems = [];
                            $seenIds = [];

                            foreach ($data as $index => $item) {
                                $position = $index + 1;

                                if (!is_array($item)) {
                                    $importErrors[] = [
                                        "position" => $position,
                                        "messages" => ["El registro debe ser un objeto JSON."]
                                    ];
                                    continue;
                                }

                                $errors = self::validateVulnerability($item, $position);

                                if (isset($item["id"]) && filter_var($item["id"], FILTER_VALIDATE_INT)) {
                                    $id = (int) $item["id"];

                                    if (isset($seenIds[$id])) {
                                        $errors[] = "El ID está duplicado dentro del archivo.";
                                    }

                                    $seenIds[$id] = true;
                                }

                                if (!empty($errors)) {
                                    $importErrors[] = [
                                        "position" => $position,
                                        "messages" => $errors
                                    ];
                                } else {
                                    $validatedItems[] = $item;
                                }
                            }

                            // Solo intentamos guardar si todos los registros son válidos.
                            if (empty($importErrors)) {
                                try {
                                    $this->conn->begin_transaction();

                                    $sql = "
                                        INSERT INTO vulnerability (
                                            id,
                                            title,
                                            description,
                                            type,
                                            source,
                                            published_date,
                                            created_at,
                                            updated_at,
                                            version,
                                            score,
                                            severity,
                                            evaluated_by
                                        ) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW(), ?, ?, ?, ?)
                                    ";

                                    $stmt = $this->conn->prepare($sql);

                                    foreach ($validatedItems as $item) {
                                        $id = (int) $item["id"];
                                        $title = $item["title"];
                                        $description = $item["description"];
                                        $type = $item["type"];
                                        $source = $item["source"];
                                        $publishedDate = self::normalizeDate($item["published_date"] ?? null);
                                        $version = $item["version"];
                                        $score = (float) $item["score"];
                                        $severity = self::getSeverity($score);
                                        $evaluatedBy = $item["evaluated_by"];

                                        $stmt->bind_param(
                                            "issssssdss",
                                            $id,
                                            $title,
                                            $description,
                                            $type,
                                            $source,
                                            $publishedDate,
                                            $version,
                                            $score,
                                            $severity,
                                            $evaluatedBy
                                        );

                                        $stmt->execute();
                                    }

                                    $this->conn->commit();
                                    $importedCount = count($validatedItems);
                                    $successMessage = "Se han importado correctamente {$importedCount} vulnerabilidades.";

                                    $stmt->close();

                                } catch (Throwable $exception) {
                                    $this->conn->rollback();
                                    $errorMessage = "No se ha podido completar la importación. Comprueba que los ID no existan ya en la base de datos.";
                                    error_log("Error de importación JSON: " . $exception->getMessage());
                                }
                            } else {
                                $errorMessage = "Se han encontrado errores. No se ha importado ningún registro.";
                            }
                        }
                    }
                }
            }
        }

        $this->render("import", [
            "activePage" => "import.php",
            "successMessage" => $successMessage,
            "errorMessage" => $errorMessage,
            "importErrors" => $importErrors,
            "importedCount" => $importedCount,
        ]);
    }
}
