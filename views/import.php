<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import | VulnFollowUp</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/import.css">
    <link rel="icon" type="image/svg+xml" href="favicon.ico">
</head>

<body>

<?php include_once __DIR__ . "/../components/sidebar.php"; ?>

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
<script src="js/import.js"></script>
</body>
</html>
