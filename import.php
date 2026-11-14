
<?php
session_start();

require_once __DIR__ . "/config/conn.php";

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function getSeverity(float $score): string {
    if ($score == 0.0) return "None";
    if ($score <= 3.9) return "Low";
    if ($score <= 6.9) return "Medium";
    if ($score <= 8.9) return "High";
    return "Critical";
}

function validateDateValue($value): bool {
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

function normalizeDate($value): ?string {
    if ($value === null || $value === "") return null;

    try {
        return (new DateTime($value))->format("Y-m-d H:i:s");
    } catch (Exception $exception) {
        return null;
    }
}

function validateVulnerability(array $item, int $position): array {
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

    if (isset($item["id"]) &&
        (!filter_var($item["id"], FILTER_VALIDATE_INT) ||
         (int)$item["id"] <= 0)) {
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
        if (isset($item[$field]) &&
            (!is_string($item[$field]) || mb_strlen($item[$field]) > $limit)) {
            $errors[] = "El campo {$field} supera el límite de {$limit} caracteres.";
        }
    }

    if (isset($item["description"]) && !is_string($item["description"])) {
        $errors[] = "La descripción debe ser texto.";
    }

    if (isset($item["version"]) &&
        !in_array($item["version"], ["3.1", "4.0"], true)) {
        $errors[] = "La versión CVSS debe ser 3.1 o 4.0.";
    }

    if (isset($item["score"])) {
        if (!is_numeric($item["score"]) ||
            !is_finite((float)$item["score"]) ||
            (float)$item["score"] < 0 ||
            (float)$item["score"] > 10) {
            $errors[] = "La puntuación CVSS debe estar entre 0 y 10.";
        }
    }

    if (array_key_exists("published_date", $item) &&
        !validateDateValue($item["published_date"])) {
        $errors[] = "La fecha de publicación no tiene un formato válido.";
    }

    return $errors;
}

$successMessage = "";
$errorMessage = "";
$importErrors = [];
$importedCount = 0;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!isset($_FILES["json_file"]) ||
        $_FILES["json_file"]["error"] !== UPLOAD_ERR_OK) {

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
                if (isset($data["vulnerabilities"]) &&
                    is_array($data["vulnerabilities"])) {
                    $data = $data["vulnerabilities"];
                }

                if (!is_array($data) || empty($data) ||
                    array_keys($data) !== range(0, count($data) - 1)) {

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

                        $errors = validateVulnerability($item, $position);

                        if (isset($item["id"]) &&
                            filter_var($item["id"], FILTER_VALIDATE_INT)) {

                            $id = (int)$item["id"];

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
                            $conn->begin_transaction();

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

                            $stmt = $conn->prepare($sql);

                            foreach ($validatedItems as $item) {
                                $id = (int)$item["id"];
                                $title = $item["title"];
                                $description = $item["description"];
                                $type = $item["type"];
                                $source = $item["source"];
                                $publishedDate = normalizeDate($item["published_date"] ?? null);
                                $version = $item["version"];
                                $score = (float)$item["score"];
                                $severity = getSeverity($score);
                                $evaluatedBy = $item["evaluated_by"];

                                $stmt->bind_param(
                                    "issssss dss",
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

                            $conn->commit();
                            $importedCount = count($validatedItems);
                            $successMessage = "Se han importado correctamente {$importedCount} vulnerabilidades.";

                            $stmt->close();

                        } catch (Throwable $exception) {
                            $conn->rollback();

                            $errorMessage = "No se ha podido completar la importación. Comprueba que los ID no existan ya en la base de datos.";

                            // El detalle técnico se registra en el servidor.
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
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import | VulnFollowUp</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f7f7f9;
            color: #171717;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            background: #fff;
            border-right: 1px solid #ececf0;
            padding: 28px 18px;
            flex-shrink: 0;
        }

        .logo {
            font-size: 20px;
            font-weight: 700;
            margin: 0 0 38px 10px;
            letter-spacing: -0.7px;
        }

        .logo span {
            color: #6335e8;
        }

        .nav-label {
            color: #a0a0aa;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1px;
            margin: 24px 10px 12px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 13px;
            margin-bottom: 5px;
            border-radius: 9px;
            color: #73737e;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: .2s;
        }

        .nav-link:hover,
        .nav-link.active {
            background: #f1edff;
            color: #6335e8;
        }

        .main {
            flex: 1;
            padding: 38px 48px;
            min-width: 0;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 36px;
        }

        .breadcrumb {
            color: #9999a3;
            font-size: 12px;
            margin-bottom: 9px;
        }

        h1 {
            font-size: 27px;
            letter-spacing: -1px;
        }

        .subtitle {
            color: #898993;
            font-size: 13px;
            margin-top: 8px;
        }

        .content {
            max-width: 1050px;
        }

        .card {
            background: white;
            border: 1px solid #ededf1;
            border-radius: 14px;
            padding: 27px;
            margin-bottom: 20px;
        }

        .card-title {
            font-size: 15px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .card-description {
            font-size: 12px;
            color: #92929c;
            line-height: 1.6;
        }

        .upload-area {
            margin-top: 23px;
            border: 1.5px dashed #d8d5e2;
            border-radius: 12px;
            padding: 45px 20px;
            text-align: center;
            background: #fcfbff;
            transition: .2s;
        }

        .upload-area.dragover {
            border-color: #6335e8;
            background: #f4f0ff;
        }

        .upload-icon {
            width: 48px;
            height: 48px;
            display: grid;
            place-items: center;
            margin: 0 auto 15px;
            background: #f0ebff;
            color: #6335e8;
            border-radius: 13px;
            font-size: 22px;
        }

        .upload-area h3 {
            font-size: 14px;
            margin-bottom: 8px;
        }

        .upload-area p {
            color: #9999a3;
            font-size: 12px;
        }

        .file-label {
            display: inline-block;
            margin-top: 18px;
            padding: 10px 17px;
            background: #6335e8;
            color: white;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        #json_file {
            display: none;
        }

        .file-name {
            margin-top: 13px;
            color: #6335e8;
            font-size: 12px;
        }

        .button {
            border: 0;
            background: #6335e8;
            color: white;
            border-radius: 8px;
            padding: 12px 19px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .button:disabled {
            opacity: .5;
            cursor: not-allowed;
        }

        .actions {
            display: flex;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 20px;
        }

        .info-item {
            background: #fafafa;
            padding: 16px;
            border-radius: 9px;
        }

        .info-item strong {
            display: block;
            font-size: 12px;
            margin-bottom: 6px;
        }

        .info-item span {
            font-size: 11px;
            color: #92929c;
        }

        .notice {
            padding: 15px 17px;
            border-radius: 9px;
            font-size: 12px;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .success {
            color: #18794e;
            background: #eaf8f0;
            border: 1px solid #c9ebd8;
        }

        .error {
            color: #b42318;
            background: #fff0ef;
            border: 1px solid #f5cfcc;
        }

        .error-list {
            margin-top: 14px;
            padding-left: 20px;
        }

        .error-list li {
            margin: 7px 0;
        }

        .code-example {
            background: #171923;
            color: #e8e8ef;
            padding: 20px;
            border-radius: 10px;
            overflow-x: auto;
            margin-top: 18px;
            font-size: 11px;
            line-height: 1.8;
        }

        .code-example code {
            font-family: monospace;
            white-space: pre;
        }

        @media (max-width: 900px) {
            .sidebar {
                width: 210px;
            }

            .main {
                padding: 28px 24px;
            }
        }

        @media (max-width: 650px) {
            .sidebar {
                display: none;
            }

            .main {
                padding: 25px 16px;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="layout">

  <?php include_once "./components/sidebar.php"?>


    <main class="main">

        <div class="topbar">
            <div>
                <div class="breadcrumb">Management / Import data</div>
                <h1>Import data</h1>
                <p class="subtitle">Import vulnerability records into your database.</p>
            </div>
        </div>

        <div class="content">

            <?php if ($successMessage): ?>
                <div class="notice success">
                    ✓ <?= e($successMessage) ?>
                </div>
            <?php endif; ?>

            <?php if ($errorMessage): ?>
                <div class="notice error">
                    <?= e($errorMessage) ?>

                    <?php if (!empty($importErrors)): ?>
                        <ul class="error-list">
                            <?php foreach ($importErrors as $error): ?>
                                <li>
                                    <strong>Registro <?= e($error["position"]) ?>:</strong>
                                    <?= e(implode(" ", $error["messages"])) ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <section class="card">
                <div class="card-title">Upload JSON file</div>
                <p class="card-description">
                    Select a JSON file containing the vulnerabilities you want to import.
                </p>

                <form method="POST" enctype="multipart/form-data">

                    <div class="upload-area" id="uploadArea">
                        <div class="upload-icon">⇧</div>

                        <h3>Drag and drop your JSON file here</h3>
                        <p>Or select a file from your computer · Maximum 5 MB</p>

                        <label for="json_file" class="file-label">
                            Select JSON file
                        </label>

                        <input
                            type="file"
                            name="json_file"
                            id="json_file"
                            accept=".json,application/json"
                            required
                        >

                        <div class="file-name" id="fileName"></div>
                    </div>

                    <div class="actions">
                        <button type="submit" class="button" id="importButton" disabled>
                            Import vulnerabilities →
                        </button>
                    </div>

                </form>
            </section>

            <section class="card">
                <div class="card-title">Import requirements</div>
                <p class="card-description">
                    Your JSON file must contain the following fields for each vulnerability.
                </p>

                <div class="info-grid">
                    <div class="info-item">
                        <strong>Required fields</strong>
                        <span>ID, title, description, type, source, version, score and evaluated_by.</span>
                    </div>

                    <div class="info-item">
                        <strong>Optional fields</strong>
                        <span>published_date. If omitted or null, it will remain empty.</span>
                    </div>

                    <div class="info-item">
                        <strong>CVSS versions</strong>
                        <span>Only CVSS 3.1 and 4.0 are accepted.</span>
                    </div>

                    <div class="info-item">
                        <strong>Score validation</strong>
                        <span>Scores must be numeric values between 0.0 and 10.0.</span>
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="card-title">JSON format example</div>
                <p class="card-description">
                    Use this structure as a template for your import file.
                </p>

                <pre class="code-example"><code>[
  {
    "id": 1001,
    "title": "Example vulnerability",
    "description": "Description of the vulnerability.",
    "type": "Remote Code Execution",
    "source": "NVD",
    "published_date": "2026-01-15 10:30:00",
    "version": "3.1",
    "score": 9.8,
    "evaluated_by": "admin"
  },
  {
    "id": 1002,
    "title": "Another vulnerability",
    "description": "Another vulnerability description.",
    "type": "Cross-Site Scripting",
    "source": "NVD",
    "published_date": null,
    "version": "4.0",
    "score": 6.5,
    "evaluated_by": "analyst"
  }
]</code></pre>
            </section>

        </div>
    </main>
</div>

<script>
    const fileInput = document.getElementById("json_file");
    const fileName = document.getElementById("fileName");
    const importButton = document.getElementById("importButton");
    const uploadArea = document.getElementById("uploadArea");

    fileInput.addEventListener("change", () => {
        const file = fileInput.files[0];

        if (!file) {
            fileName.textContent = "";
            importButton.disabled = true;
            return;
        }

        if (!file.name.toLowerCase().endsWith(".json")) {
            fileName.textContent = "Please select a JSON file.";
            importButton.disabled = true;
            fileInput.value = "";
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            fileName.textContent = "The file exceeds the 5 MB limit.";
            importButton.disabled = true;
            fileInput.value = "";
            return;
        }

        fileName.textContent = "Selected: " + file.name;
        importButton.disabled = false;
    });

    uploadArea.addEventListener("dragover", (event) => {
        event.preventDefault();
        uploadArea.classList.add("dragover");
    });

    uploadArea.addEventListener("dragleave", () => {
        uploadArea.classList.remove("dragover");
    });

    uploadArea.addEventListener("drop", (event) => {
        event.preventDefault();
        uploadArea.classList.remove("dragover");

        const file = event.dataTransfer.files[0];

        if (!file || !file.name.toLowerCase().endsWith(".json")) {
            fileName.textContent = "Please drop a JSON file.";
            return;
        }

        const transfer = new DataTransfer();
        transfer.items.add(file);
        fileInput.files = transfer.files;
        fileInput.dispatchEvent(new Event("change"));
    });
</script>

</body>
</html>
