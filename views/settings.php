<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Settings | VulnFollowUp</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/settings.css">
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
</head>

<body>

<?php include_once __DIR__ . "/../components/sidebar.php"; ?>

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

</body>
</html>
