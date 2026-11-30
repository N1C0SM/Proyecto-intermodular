<?php

require_once __DIR__ . "/BaseController.php";
require_once __DIR__ . "/../config/conn.php";

class ProvidersController extends BaseController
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

        $validCriticalities = ["LOW", "MEDIUM", "HIGH", "CRITICAL"];
        $validStatuses = ["ACTIVE", "INACTIVE"];

        /* REGISTER PROVIDER */
        if ($this->isPost()) {
            if (!$this->validateCsrfToken($_POST["csrf_token"] ?? null)) {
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
                } elseif ($reviewDate !== "" && !DateTime::createFromFormat("!Y-m-d", $reviewDate)) {
                    $errorMessage = "La fecha de revisión no es válida.";
                } elseif (!is_array($assetIds)) {
                    $errorMessage = "La selección de activos no es válida.";
                } else {
                    $assetIds = array_unique(array_map("intval", $assetIds));
                    $assetIds = array_filter($assetIds, fn($id) => $id > 0);

                    try {
                        $this->conn->begin_transaction();

                        $sql = "
                            INSERT INTO provider (
                                name, service, criticality, contract_reference,
                                review_date, contact_name, contact_email, status
                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                        ";

                        $stmt = $this->conn->prepare($sql);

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
                        $providerId = $this->conn->insert_id;
                        $stmt->close();

                        if (!empty($assetIds)) {
                            $checkAsset = $this->conn->prepare("SELECT id FROM asset WHERE id = ?");
                            $insertRelation = $this->conn->prepare("INSERT INTO provider_asset (provider_id, asset_id) VALUES (?, ?)");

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

                        $this->conn->commit();
                        $successMessage = "Proveedor registrado correctamente.";

                    } catch (Throwable $exception) {
                        $this->conn->rollback();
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
            LEFT JOIN provider_asset pa ON pa.provider_id = p.id
            LEFT JOIN asset a ON a.id = pa.asset_id
            WHERE 1 = 1
        ";

        $params = [];
        $types = "";

        if ($search !== "") {
            $sql .= " AND (p.name LIKE ? OR p.service LIKE ? OR p.contact_name LIKE ?)";
            $term = "%{$search}%";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $types .= "sss";
        }

        if ($criticalityFilter !== "" && in_array($criticalityFilter, $validFilters, true)) {
            $sql .= " AND p.criticality = ?";
            $params[] = $criticalityFilter;
            $types .= "s";
        }

        $sql .= " GROUP BY p.id ORDER BY p.id DESC";

        $stmt = $this->conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $providers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        /* ASSETS FOR MODAL */
        $assetsResult = $this->conn->query("SELECT id, name FROM asset ORDER BY name ASC");
        $availableAssets = $assetsResult->fetch_all(MYSQLI_ASSOC);

        /* SUMMARY STATS */
        $summary = [
            "total" => 0,
            "critical" => 0,
            "overdue" => 0,
        ];

        $totalRes = $this->conn->query("SELECT COUNT(*) AS c FROM provider");
        $summary["total"] = (int) ($totalRes->fetch_assoc()["c"] ?? 0);

        $critRes = $this->conn->query("SELECT COUNT(*) AS c FROM provider WHERE criticality = 'CRITICAL'");
        $summary["critical"] = (int) ($critRes->fetch_assoc()["c"] ?? 0);

        $overdueRes = $this->conn->query("
            SELECT COUNT(*) AS c
            FROM provider
            WHERE status = 'ACTIVE'
              AND review_date IS NOT NULL
              AND review_date < CURRENT_DATE()
        ");
        $summary["overdue"] = (int) ($overdueRes->fetch_assoc()["c"] ?? 0);

        $this->render("providers", [
            "activePage" => "providers.php",
            "csrfToken" => $csrfToken,
            "successMessage" => $successMessage,
            "errorMessage" => $errorMessage,
            "search" => $search,
            "criticalityFilter" => $criticalityFilter,
            "validFilters" => $validFilters,
            "providers" => $providers,
            "assets" => $availableAssets,
            "summary" => $summary,
        ]);
    }
}
