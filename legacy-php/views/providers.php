<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Providers | VulnFollowUp</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/providers.css">
    <link rel="icon" type="image/svg+xml" href="favicon.ico">
</head>

<body>

<?php include_once __DIR__ . "/../components/sidebar.php"; ?>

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
<script src="js/providers.js"></script>
</body>
</html>
