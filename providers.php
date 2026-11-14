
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

/* REGISTER PROVIDER */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $errorMessage = "La solicitud no es válida. Recarga la página.";
    } else {

        $name = trim($_POST["name"] ?? "");
        $service = trim($_POST["service"] ?? "");
        $criticality = $_POST["criticality"] ?? "";
        $contract = trim($_POST["contract_reference"] ?? "");
        $reviewDate = $_POST["review_date"] ?? "";
        $contactName = trim($_POST["contact_name"] ?? "");
        $contactEmail = trim($_POST["contact_email"] ?? "");
        $status = $_POST["status"] ?? "ACTIVE";
        $assetIds = $_POST["assets"] ?? [];

        $validCriticalities = ["LOW", "MEDIUM", "HIGH", "CRITICAL"];
        $validStatuses = ["ACTIVE", "INACTIVE"];

        if ($name === "" || mb_strlen($name) > 150) {
            $errorMessage = "El nombre es obligatorio y no puede superar 150 caracteres.";
        } elseif ($service === "" || mb_strlen($service) > 255) {
            $errorMessage = "El servicio es obligatorio y no puede superar 255 caracteres.";
        } elseif (!in_array($criticality, $validCriticalities, true)) {
            $errorMessage = "Selecciona una criticidad válida.";
        } elseif (!in_array($status, $validStatuses, true)) {
            $errorMessage = "Selecciona un estado válido.";
        } elseif ($contactEmail !== "" && !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
            $errorMessage = "El correo electrónico no es válido.";
        } elseif ($reviewDate !== "" &&
            !DateTime::createFromFormat("!Y-m-d", $reviewDate)) {
            $errorMessage = "La fecha de revisión no es válida.";
        } elseif (!is_array($assetIds)) {
            $errorMessage = "La selección de activos no es válida.";
        } else {

            $assetIds = array_unique(array_map("intval", $assetIds));
            $assetIds = array_filter($assetIds, fn($id) => $id > 0);

            try {
                $conn->begin_transaction();

                $sql = "
                    INSERT INTO provider (
                        name, service, criticality, contract_reference,
                        review_date, contact_name, contact_email, status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ";

                $stmt = $conn->prepare($sql);

                $reviewDateValue = $reviewDate !== "" ? $reviewDate : null;
                $contractValue = $contract !== "" ? $contract : null;
                $contactNameValue = $contactName !== "" ? $contactName : null;
                $contactEmailValue = $contactEmail !== "" ? $contactEmail : null;

                $stmt->bind_param(
                    "ssssssss",
                    $name,
                    $service,
                    $criticality,
                    $contractValue,
                    $reviewDateValue,
                    $contactNameValue,
                    $contactEmailValue,
                    $status
                );

                $stmt->execute();
                $providerId = $conn->insert_id;
                $stmt->close();

                if (!empty($assetIds)) {
                    $checkAsset = $conn->prepare(
                        "SELECT id FROM asset WHERE id = ?"
                    );

                    $insertRelation = $conn->prepare(
                        "INSERT INTO provider_asset (provider_id, asset_id)
                         VALUES (?, ?)"
                    );

                    foreach ($assetIds as $assetId) {
                        $checkAsset->bind_param("i", $assetId);
                        $checkAsset->execute();

                        if (!$checkAsset->get_result()->fetch_assoc()) {
                            throw new Exception("Uno de los activos seleccionados no existe.");
                        }

                        $insertRelation->bind_param("ii", $providerId, $assetId);
                        $insertRelation->execute();
                    }

                    $checkAsset->close();
                    $insertRelation->close();
                }

                $conn->commit();
                $successMessage = "Proveedor registrado correctamente.";

            } catch (Throwable $exception) {
                $conn->rollback();
                error_log("Error al registrar proveedor: " . $exception->getMessage());
                $errorMessage = "No se ha podido registrar el proveedor.";
            }
        }
    }
}

/* FILTERS */
$search = trim($_GET["search"] ?? "");
$criticalityFilter = $_GET["criticality"] ?? "";

$validFilters = ["LOW", "MEDIUM", "HIGH", "CRITICAL"];

$sql = "
    SELECT
        p.id,
        p.name,
        p.service,
        p.criticality,
        p.contract_reference,
        p.review_date,
        p.contact_name,
        p.contact_email,
        p.status,
        GROUP_CONCAT(a.name ORDER BY a.name SEPARATOR ', ') AS assets
    FROM provider p
    LEFT JOIN provider_asset pa ON p.id = pa.provider_id
    LEFT JOIN asset a ON pa.asset_id = a.id
    WHERE 1=1
";

$params = [];
$types = "";

if ($search !== "") {
    $sql .= " AND (p.name LIKE ? OR p.service LIKE ? OR p.contact_name LIKE ?)";
    $value = "%" . $search . "%";
    $params[] = $value;
    $params[] = $value;
    $params[] = $value;
    $types .= "sss";
}

if (in_array($criticalityFilter, $validFilters, true)) {
    $sql .= " AND p.criticality = ?";
    $params[] = $criticalityFilter;
    $types .= "s";
}

$sql .= "
    GROUP BY p.id
    ORDER BY
        CASE p.criticality
            WHEN 'CRITICAL' THEN 1
            WHEN 'HIGH' THEN 2
            WHEN 'MEDIUM' THEN 3
            ELSE 4
        END,
        p.name ASC
";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$providers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/* SUMMARY */
$summaryResult = $conn->query("
    SELECT
        COUNT(*) AS total,
        SUM(criticality = 'CRITICAL') AS critical,
        SUM(
            review_date IS NOT NULL
            AND review_date < CURDATE()
            AND status = 'ACTIVE'
        ) AS overdue
    FROM provider
");

$summary = $summaryResult->fetch_assoc();

/* ASSETS FOR THE FORM */
$assetsResult = $conn->query("
    SELECT id, name, type
    FROM asset
    ORDER BY name ASC
");

$assets = $assetsResult->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Providers | VulnFollowUp</title>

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

        .sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            width: 302px;
            display: flex;
            flex-direction: column;
            padding: 28px 13px 18px;
            background: #fff;
            border-right: 1px solid var(--border);
            z-index: 10;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 0 23px;
            margin-bottom: 48px;
        }

        .brand-logo {
            width: 39px;
            height: 39px;
            color: var(--purple);
        }

        .brand-name {
            font-size: 22px;
            font-weight: 750;
            letter-spacing: -.8px;
        }

        .nav-menu {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 16px;
            min-height: 49px;
            padding: 0 20px;
            border-radius: 11px;
            color: #17191f;
            font-size: 16px;
            font-weight: 500;
            text-decoration: none;
            transition: .2s;
        }

        .nav-link:hover {
            background: #f7f5ff;
            color: var(--purple);
        }

        .nav-link.active {
            background: #eee8ff;
            color: var(--purple);
            font-weight: 650;
        }

        .nav-link svg {
            width: 22px;
            height: 22px;
            stroke: currentColor;
            stroke-width: 1.8;
            fill: none;
        }

        .nav-separator {
            height: 1px;
            background: var(--border);
            margin: 13px 15px;
        }

        .sidebar-user {
            margin-top: auto;
            padding: 16px 12px 0;
            border-top: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: #e9ebf1;
            font-weight: 600;
            font-size: 15px;
        }

        .user-info {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }

        .user-info strong {
            font-size: 14px;
        }

        .user-info span {
            color: var(--muted);
            font-size: 12px;
        }
        .layout {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            background: white;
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

        .main {
            flex: 1;
            min-width: 0;
            padding: 38px 45px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 32px;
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

        .primary-button {
            border: 0;
            background: #6335e8;
            color: white;
            padding: 12px 17px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 17px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            border: 1px solid #ededf1;
            border-radius: 12px;
            padding: 21px;
        }

        .stat-label {
            color: #92929c;
            font-size: 12px;
        }

        .stat-value {
            font-size: 27px;
            font-weight: 700;
            margin-top: 13px;
            letter-spacing: -1px;
        }

        .stat-note {
            font-size: 11px;
            color: #9999a3;
            margin-top: 5px;
        }

        .toolbar {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 17px;
        }

        .filters {
            display: flex;
            gap: 10px;
            flex: 1;
        }

        input, select {
            border: 1px solid #e6e6eb;
            border-radius: 8px;
            padding: 11px 13px;
            font-family: inherit;
            font-size: 12px;
            background: white;
            color: #333;
            outline: none;
        }

        input:focus, select:focus {
            border-color: #9c83ed;
        }

        .search {
            width: min(320px, 100%);
        }

        .table-card {
            background: white;
            border: 1px solid #ededf1;
            border-radius: 12px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th {
            text-align: left;
            background: #fafafa;
            color: #92929c;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: .5px;
            padding: 15px 18px;
            font-weight: 600;
        }

        td {
            padding: 17px 18px;
            border-top: 1px solid #f0f0f3;
            font-size: 12px;
            vertical-align: middle;
        }

        .provider-name {
            font-weight: 600;
            color: #222;
        }

        .secondary {
            display: block;
            color: #9999a3;
            font-size: 11px;
            margin-top: 5px;
        }

        .pill {
            display: inline-block;
            padding: 6px 9px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
        }

        .critical {
            color: #c0392b;
            background: #fff0ee;
        }

        .high {
            color: #b96b16;
            background: #fff5e8;
        }

        .medium {
            color: #987b17;
            background: #fff9dc;
        }

        .low {
            color: #26835c;
            background: #eaf8f0;
        }

        .active {
            color: #26835c;
            background: #eaf8f0;
        }

        .inactive {
            color: #777;
            background: #f0f0f2;
        }

        .overdue {
            color: #c0392b;
            font-weight: 600;
        }

        .notice {
            padding: 14px 17px;
            border-radius: 9px;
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

        .empty {
            padding: 45px;
            text-align: center;
            color: #9999a3;
            font-size: 13px;
        }

        dialog {
            border: 0;
            border-radius: 14px;
            width: min(560px, calc(100% - 30px));
            max-height: 90vh;
            margin: auto;
            padding: 0;
            box-shadow: 0 20px 70px #0002;
        }

        dialog::backdrop {
            background: #17171766;
        }

        .modal-content {
            padding: 26px;
            overflow-y: auto;
            max-height: 90vh;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
        }

        .modal-header h2 {
            font-size: 18px;
        }

        .close-button {
            border: 0;
            background: #f2f2f5;
            width: 30px;
            height: 30px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 18px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 7px;
            margin-bottom: 15px;
        }

        .field.full {
            grid-column: 1 / -1;
        }

        .field label {
            font-size: 11px;
            font-weight: 600;
            color: #555;
        }

        .field input,
        .field select {
            width: 100%;
        }

        .asset-list {
            max-height: 140px;
            overflow-y: auto;
            border: 1px solid #e6e6eb;
            border-radius: 8px;
            padding: 10px;
        }

        .asset-option {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 7px 3px;
            font-size: 12px;
        }

        .asset-option input {
            width: auto;
        }

        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
        }

        .secondary-button {
            background: #f2f2f5;
            color: #444;
            border: 0;
            border-radius: 8px;
            padding: 11px 16px;
            font-size: 12px;
            cursor: pointer;
        }

        @media(max-width: 900px) {
            .sidebar { width: 210px; }
            .main { padding: 28px 22px; }
        }

        @media(max-width: 650px) {
            .sidebar { display: none; }
            .main { padding: 24px 15px; }
            .stats { grid-template-columns: 1fr; }
            .topbar { align-items: flex-start; flex-direction: column; }
            .toolbar, .filters { flex-direction: column; }
            .search { width: 100%; }
        }
    </style>
</head>

<body>

<div class="layout">

        <?php include_once "./components/sidebar.php"?>

    <main class="main">

        <div class="topbar">
            <div>
                <div class="breadcrumb">General / Providers</div>
                <h1>Providers</h1>
                <p class="subtitle">Manage your third-party technology providers.</p>
            </div>

            <button class="primary-button" onclick="openModal()">
                + Add provider
            </button>
        </div>

        <?php if ($successMessage): ?>
            <div class="notice success"><?= e($successMessage) ?></div>
        <?php endif; ?>

        <?php if ($errorMessage): ?>
            <div class="notice error"><?= e($errorMessage) ?></div>
        <?php endif; ?>

        <section class="stats">
            <div class="stat-card">
                <div class="stat-label">Total providers</div>
                <div class="stat-value"><?= (int)$summary["total"] ?></div>
                <div class="stat-note">Registered providers</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Critical providers</div>
                <div class="stat-value"><?= (int)$summary["critical"] ?></div>
                <div class="stat-note">Providers with critical classification</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Overdue reviews</div>
                <div class="stat-value"><?= (int)$summary["overdue"] ?></div>
                <div class="stat-note">Active providers requiring review</div>
            </div>
        </section>

        <form method="GET" class="toolbar">
            <div class="filters">
                <input
                    type="search"
                    class="search"
                    name="search"
                    placeholder="Search providers..."
                    value="<?= e($search) ?>"
                >

                <select name="criticality">
                    <option value="">All criticalities</option>
                    <?php foreach ($validFilters as $filter): ?>
                        <option
                            value="<?= e($filter) ?>"
                            <?= $criticalityFilter === $filter ? "selected" : "" ?>
                        >
                            <?= e(ucfirst(strtolower($filter))) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button class="primary-button" type="submit">Filter</button>
            </div>
        </form>

        <section class="table-card">
            <?php if (empty($providers)): ?>
                <div class="empty">No providers found.</div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Provider</th>
                            <th>Service</th>
                            <th>Criticality</th>
                            <th>Assets</th>
                            <th>Review date</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php foreach ($providers as $provider): ?>
                        <?php
                            $criticalityClass = strtolower($provider["criticality"]);
                            $statusClass = strtolower($provider["status"]);

                            $isOverdue = (
                                $provider["review_date"] !== null &&
                                $provider["review_date"] < date("Y-m-d") &&
                                $provider["status"] === "ACTIVE"
                            );
                        ?>

                        <tr>
                            <td>
                                <span class="provider-name"><?= e($provider["name"]) ?></span>
                                <span class="secondary">
                                    <?= e($provider["contact_name"] ?: "No contact assigned") ?>
                                </span>
                            </td>

                            <td>
                                <?= e($provider["service"]) ?>
                                <span class="secondary">
                                    <?= e($provider["contract_reference"] ?: "No contract reference") ?>
                                </span>
                            </td>

                            <td>
                                <span class="pill <?= e($criticalityClass) ?>">
                                    <?= e(ucfirst(strtolower($provider["criticality"]))) ?>
                                </span>
                            </td>

                            <td>
                                <?= e($provider["assets"] ?: "No linked assets") ?>
                            </td>

                            <td>
                                <?php if ($provider["review_date"]): ?>
                                    <span class="<?= $isOverdue ? "overdue" : "" ?>">
                                        <?= e(date("d/m/Y", strtotime($provider["review_date"]))) ?>
                                    </span>
                                    <?php if ($isOverdue): ?>
                                        <span class="secondary overdue">Review overdue</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="secondary">Not scheduled</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="pill <?= e($statusClass) ?>">
                                    <?= e(ucfirst(strtolower($provider["status"]))) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>

    </main>
</div>

<dialog id="providerModal">
    <div class="modal-content">

        <div class="modal-header">
            <h2>Add provider</h2>
            <button type="button" class="close-button" onclick="closeModal()">×</button>
        </div>

        <form method="POST">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION["csrf_token"]) ?>"
            >

            <div class="form-grid">

                <div class="field full">
                    <label for="name">Provider name *</label>
                    <input type="text" id="name" name="name" maxlength="150" required>
                </div>

                <div class="field full">
                    <label for="service">Service provided *</label>
                    <input type="text" id="service" name="service" maxlength="255" required>
                </div>

                <div class="field">
                    <label for="criticality">Criticality *</label>
                    <select id="criticality" name="criticality" required>
                        <option value="">Select</option>
                        <option value="LOW">Low</option>
                        <option value="MEDIUM">Medium</option>
                        <option value="HIGH">High</option>
                        <option value="CRITICAL">Critical</option>
                    </select>
                </div>

                <div class="field">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="ACTIVE">Active</option>
                        <option value="INACTIVE">Inactive</option>
                    </select>
                </div>

                <div class="field">
                    <label for="contract_reference">Contract reference</label>
                    <input type="text" id="contract_reference" name="contract_reference" maxlength="100">
                </div>

                <div class="field">
                    <label for="review_date">Review date</label>
                    <input type="date" id="review_date" name="review_date">
                </div>

                <div class="field">
                    <label for="contact_name">Contact name</label>
                    <input type="text" id="contact_name" name="contact_name" maxlength="100">
                </div>

                <div class="field">
                    <label for="contact_email">Contact email</label>
                    <input type="email" id="contact_email" name="contact_email" maxlength="255">
                </div>

                <div class="field full">
                    <label>Associated assets</label>

                    <div class="asset-list">
                        <?php if (empty($assets)): ?>
                            <span class="secondary">No assets registered yet.</span>
                        <?php else: ?>
                            <?php foreach ($assets as $asset): ?>
                                <label class="asset-option">
                                    <input
                                        type="checkbox"
                                        name="assets[]"
                                        value="<?= (int)$asset["id"] ?>"
                                    >
                                    <?= e($asset["name"]) ?>
                                    <span class="secondary">
                                        <?= e($asset["type"]) ?>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

            <div class="modal-actions">
                <button type="button" class="secondary-button" onclick="closeModal()">
                    Cancel
                </button>

                <button type="submit" class="primary-button">
                    Save provider
                </button>
            </div>
        </form>
    </div>
</dialog>

<script>
    const modal = document.getElementById("providerModal");

    function openModal() {
        modal.showModal();
    }

    function closeModal() {
        modal.close();
    }

    modal.addEventListener("click", (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });
</script>

</body>
</html>
