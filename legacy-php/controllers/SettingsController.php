<?php

require_once __DIR__ . "/BaseController.php";
require_once __DIR__ . "/../config/conn.php";

class SettingsController extends BaseController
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

    public function index(): void
    {
        $this->startSession();
        $csrfToken = $this->getCsrfToken();

        $successMessage = "";
        $errorMessage = "";

        $validDateFormats = [
            "d/m/Y",
            "Y-m-d",
            "m/d/Y"
        ];

        $validItemsPerPage = [10, 25, 50, 100];
        $timezones = DateTimeZone::listIdentifiers();

        try {
            $this->conn->query("
                INSERT IGNORE INTO settings (id)
                VALUES (1)
            ");

            $result = $this->conn->query("
                SELECT *
                FROM settings
                WHERE id = 1
            ");

            $settings = $result->fetch_assoc();

            if (!$settings) {
                throw new Exception("No se ha podido cargar la configuración.");
            }

        } catch (Throwable $exception) {
            error_log("Error loading settings: " . $exception->getMessage());
            die("No se ha podido cargar la configuración.");
        }

        /* SAVE SETTINGS */
        if ($this->isPost()) {
            if (!$this->validateCsrfToken($_POST["csrf_token"] ?? null)) {
                $errorMessage = "La solicitud no es válida. Recarga la página.";
            } else {
                $organizationName = trim($_POST["organization_name"] ?? "");
                $timezone = $_POST["timezone"] ?? "";
                $dateFormat = $_POST["date_format"] ?? "";
                $itemsPerPage = filter_var(
                    $_POST["items_per_page"] ?? null,
                    FILTER_VALIDATE_INT
                );

                if ($organizationName === "" || mb_strlen($organizationName) > 150) {
                    $errorMessage = "El nombre es obligatorio y no puede superar 150 caracteres.";
                } elseif (!in_array($timezone, $timezones, true)) {
                    $errorMessage = "Selecciona una zona horaria válida.";
                } elseif (!in_array($dateFormat, $validDateFormats, true)) {
                    $errorMessage = "Selecciona un formato de fecha válido.";
                } elseif ($itemsPerPage === false || !in_array($itemsPerPage, $validItemsPerPage, true)) {
                    $errorMessage = "Selecciona un número de registros válido.";
                } else {
                    try {
                        $stmt = $this->conn->prepare("
                            UPDATE settings
                            SET
                                organization_name = ?,
                                timezone = ?,
                                date_format = ?,
                                items_per_page = ?,
                                updated_at = NOW()
                            WHERE id = 1
                        ");

                        $stmt->bind_param(
                            "sssi",
                            $organizationName,
                            $timezone,
                            $dateFormat,
                            $itemsPerPage
                        );

                        $stmt->execute();
                        $stmt->close();

                        $result = $this->conn->query("
                            SELECT *
                            FROM settings
                            WHERE id = 1
                        ");

                        $settings = $result->fetch_assoc();
                        $successMessage = "Configuración guardada correctamente.";

                    } catch (Throwable $exception) {
                        error_log("Error saving settings: " . $exception->getMessage());
                        $errorMessage = "No se han podido guardar los cambios.";
                    }
                }
            }
        }

        $this->render("settings", [
            "activePage" => "settings.php",
            "csrfToken" => $csrfToken,
            "successMessage" => $successMessage,
            "errorMessage" => $errorMessage,
            "settings" => $settings,
            "validDateFormats" => $validDateFormats,
            "validItemsPerPage" => $validItemsPerPage,
            "timezones" => $timezones,
        ]);
    }
}
