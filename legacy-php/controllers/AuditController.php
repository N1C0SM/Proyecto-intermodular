<?php

require_once __DIR__ . "/BaseController.php";
require_once __DIR__ . "/../config/conn.php";
require_once __DIR__ . "/../functions/audit.php";

class AuditController extends BaseController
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

    public static function actionLabel(string $action): string
    {
        return match (strtolower($action)) {
            "create", "created" => "Creación",
            "update", "updated" => "Actualización",
            "delete", "deleted" => "Eliminación",
            "login" => "Inicio de sesión",
            "logout" => "Cierre de sesión",
            "import" => "Importación",
            default => $action
        };
    }

    public static function actionClass(string $action): string
    {
        return match (strtolower($action)) {
            "create", "created" => "created",
            "update", "updated" => "updated",
            "delete", "deleted" => "deleted",
            "login" => "login",
            "logout" => "logout",
            "import" => "import",
            default => ""
        };
    }

    public function index(): void
    {
        if (!function_exists('actionLabel')) {
            function actionLabel(string $action): string {
                return AuditController::actionLabel($action);
            }
        }

        if (!function_exists('actionClass')) {
            function actionClass(string $action): string {
                return AuditController::actionClass($action);
            }
        }

        $search = trim($_GET["search"] ?? "");
        $entityType = trim($_GET["entity_type"] ?? "");
        $action = trim($_GET["action"] ?? "");

        $logs = getAllAuditLogs($this->conn, $search, $entityType, $action);
        $totalLogs = getTotalAuditLogs($this->conn);
        $entityTypes = getAuditEntityTypes($this->conn);
        $actions = getAuditActions($this->conn);

        $this->render("audit", [
            "activePage" => "audit.php",
            "search" => $search,
            "entityType" => $entityType,
            "action" => $action,
            "logs" => $logs,
            "totalLogs" => $totalLogs,
            "entityTypes" => $entityTypes,
            "actions" => $actions,
        ]);
    }
}
