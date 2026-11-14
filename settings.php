
<?php
session_start();

require_once __DIR__ . "/config/conn.php";

function e($value): string {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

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
    $conn->query("
        INSERT IGNORE INTO settings (id)
        VALUES (1)
    ");

    $result = $conn->query("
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
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $errorMessage = "La solicitud no es válida. Recarga la página.";

    } else {

        $organizationName = trim($_POST["organization_name"] ?? "");
        $timezone = $_POST["timezone"] ?? "";
        $dateFormat = $_POST["date_format"] ?? "";
        $itemsPerPage = filter_var(
            $_POST["items_per_page"] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $organizationName === "" ||
            mb_strlen($organizationName) > 150
        ) {
            $errorMessage = "El nombre es obligatorio y no puede superar 150 caracteres.";

        } elseif (!in_array($timezone, $timezones, true)) {
            $errorMessage = "Selecciona una zona horaria válida.";

        } elseif (!in_array($dateFormat, $validDateFormats, true)) {
            $errorMessage = "Selecciona un formato de fecha válido.";

        } elseif (
            $itemsPerPage === false ||
            !in_array($itemsPerPage, $validItemsPerPage, true)
        ) {
            $errorMessage = "Selecciona un número de registros válido.";

        } else {

            try {
                $stmt = $conn->prepare("
                    UPDATE settings
                    SET
                        organization_name = ?,
                        timezone = ?,
                        date_format = ?,
                        items_per_page = ?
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

                // Actualizamos la configuración de la sesión actual.
                date_default_timezone_set($timezone);

                $settings = [
                    "id" => 1,
                    "organization_name" => $organizationName,
                    "timezone" => $timezone,
                    "date_format" => $dateFormat,
                    "items_per_page" => $itemsPerPage
                ];

                $successMessage = "Settings updated successfully.";

            } catch (Throwable $exception) {
                error_log("Error updating settings: " . $exception->getMessage());
                $errorMessage = "No se ha podido guardar la configuración.";
            }
        }
    }
}

date_default_timezone_set($settings["timezone"]);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Settings | VulnFollowUp</title>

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
            font-family: Inter, sans-serif;
            background: #f7f7f9;
            color: #171717;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        /* SIDEBAR */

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
            letter-spacing: -.7px;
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
            gap: 12px;
            padding: 12px 13px;
            margin-bottom: 5px;
            border-radius: 9px;
            color: #73737e;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
        }

        .nav-link:hover,
        .nav-link.active {
            background: #f1edff;
            color: #6335e8;
        }

        /* MAIN */

        .main {
            flex: 1;
            min-width: 0;
            padding: 38px 45px;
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
            max-width: 900px;
            margin-top: 32px;
        }

        /* SETTINGS NAVIGATION */

        .settings-layout {
            display: grid;
            grid-template-columns: 190px minmax(0, 1fr);
            gap: 22px;
            align-items: start;
        }

        .settings-nav {
            background: white;
            border: 1px solid #ededf1;
            border-radius: 12px;
            padding: 10px;
        }

        .settings-nav a {
            display: block;
            padding: 11px 12px;
            color: #777780;
            text-decoration: none;
            font-size: 12px;
            border-radius: 7px;
        }

        .settings-nav a.active {
            color: #6335e8;
            background: #f1edff;
            font-weight: 600;
        }

        /* CARDS */

        .card {
            background: white;
            border: 1px solid #ededf1;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 18px;
        }

        .card-header {
            padding-bottom: 19px;
            border-bottom: 1px solid #f0f0f3;
            margin-bottom: 21px;
        }

        .card-title {
            font-size: 14px;
            font-weight: 600;
        }

        .card-description {
            color: #92929c;
            font-size: 11px;
            line-height: 1.6;
            margin-top: 7px;
        }

        /* FORM */

        .field {
            margin-bottom: 21px;
        }

        .field:last-child {
            margin-bottom: 0;
        }

        .field label {
            display: block;
            color: #444;
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .field input,
        .field select {
            width: 100%;
            height: 42px;
            padding: 0 12px;
            border: 1px solid #e5e5eb;
            border-radius: 8px;
            background: white;
            color: #333;
            font-family: inherit;
            font-size: 12px;
            outline: none;
        }

        .field input:focus,
        .field select:focus {
            border-color: #9678ed;
        }

        .field small {
            display: block;
            color: #9999a3;
            font-size: 10px;
            margin-top: 7px;
        }

        .field-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 17px;
        }

        /* BUTTONS */

        .footer {
            display: flex;
            justify-content: flex-end;
            padding-top: 20px;
            border-top: 1px solid #f0f0f3;
            margin-top: 23px;
        }

        .save-button {
            background: #6335e8;
            color: white;
            border: 0;
            border-radius: 8px;
            padding: 12px 19px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .save-button:hover {
            background: #5126ce;
        }

        /* NOTICES */

        .notice {
            padding: 13px 16px;
            border-radius: 8px;
            font-size: 12px;
            margin-bottom: 18px;
        }

        .success {
            background: #eaf8f0;
            color: #18794e;
        }

        .error {
            background: #fff0ef;
            color: #b42318;
        }

        .version {
            color: #9999a3;
            font-size: 11px;
            text-align: right;
            margin-top: 18px;
        }

        @media(max-width: 850px) {
            .sidebar {
                width: 210px;
            }

            .main {
                padding: 28px 22px;
            }

            .settings-layout {
                grid-template-columns: 1fr;
            }

            .settings-nav {
                display: flex;
                overflow-x: auto;
            }

            .settings-nav a {
                white-space: nowrap;
            }
        }

        @media(max-width: 600px) {
            .sidebar {
                display: none;
            }

            .main {
                padding: 24px 15px;
            }

            .field-row {
                grid-template-columns: 1fr;
                gap: 0;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <?php include_once "./components/sidebar.php"?>


    <main class="main">

        <div class="breadcrumb">Management / Settings</div>

        <h1>Settings</h1>

        <p class="subtitle">
            Manage your application preferences and configuration.
        </p>

        <div class="content">

            <?php if ($successMessage): ?>
                <div class="notice success">
                    ✓ <?= e($successMessage) ?>
                </div>
            <?php endif; ?>

            <?php if ($errorMessage): ?>
                <div class="notice error">
                    <?= e($errorMessage) ?>
                </div>
            <?php endif; ?>

            <div class="settings-layout">

                <nav class="settings-nav">
                    <a href="#general" class="active">General</a>
                    <a href="#regional">Regional</a>
                    <a href="#data">Data display</a>
                </nav>

                <form method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION["csrf_token"]) ?>"
                    >

                    <section class="card" id="general">

                        <div class="card-header">
                            <div class="card-title">General settings</div>

                            <p class="card-description">
                                Basic information about your VulnFollowUp installation.
                            </p>
                        </div>

                        <div class="field">
                            <label for="organization_name">
                                Organization name
                            </label>

                            <input
                                type="text"
                                id="organization_name"
                                name="organization_name"
                                maxlength="150"
                                value="<?= e($settings["organization_name"]) ?>"
                                required
                            >

                            <small>
                                The name associated with this installation.
                            </small>
                        </div>

                    </section>

                    <section class="card" id="regional">

                        <div class="card-header">
                            <div class="card-title">Regional preferences</div>

                            <p class="card-description">
                                Configure how dates and times are handled.
                            </p>
                        </div>

                        <div class="field">
                            <label for="timezone">Timezone</label>

                            <select id="timezone" name="timezone" required>
                                <?php foreach ($timezones as $timezone): ?>
                                    <option
                                        value="<?= e($timezone) ?>"
                                        <?= $settings["timezone"] === $timezone ? "selected" : "" ?>
                                    >
                                        <?= e($timezone) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <small>
                                Current time:
                                <?= e(date("d/m/Y H:i:s")) ?>
                            </small>
                        </div>

                        <div class="field">
                            <label for="date_format">Date format</label>

                            <select id="date_format" name="date_format" required>
                                <option
                                    value="d/m/Y"
                                    <?= $settings["date_format"] === "d/m/Y" ? "selected" : "" ?>
                                >
                                    DD/MM/YYYY
                                </option>

                                <option
                                    value="Y-m-d"
                                    <?= $settings["date_format"] === "Y-m-d" ? "selected" : "" ?>
                                >
                                    YYYY-MM-DD
                                </option>

                                <option
                                    value="m/d/Y"
                                    <?= $settings["date_format"] === "m/d/Y" ? "selected" : "" ?>
                                >
                                    MM/DD/YYYY
                                </option>
                            </select>
                        </div>

                    </section>

                    <section class="card" id="data">

                        <div class="card-header">
                            <div class="card-title">Data display</div>

                            <p class="card-description">
                                Configure how many records appear in your tables.
                            </p>
                        </div>

                        <div class="field">
                            <label for="items_per_page">
                                Records per page
                            </label>

                            <select
                                id="items_per_page"
                                name="items_per_page"
                                required
                            >
                                <?php foreach ($validItemsPerPage as $number): ?>
                                    <option
                                        value="<?= $number ?>"
                                        <?= (int)$settings["items_per_page"] === $number ? "selected" : "" ?>
                                    >
                                        <?= $number ?> records
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                    </section>

                    <div class="footer">
                        <button type="submit" class="save-button">
                            Save changes →
                        </button>
                    </div>

                </form>

            </div>

            <div class="version">
                VulnFollowUp · Application settings
            </div>

        </div>

    </main>

</div>

</body>
</html>
