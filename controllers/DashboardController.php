<?php

require_once __DIR__ . "/BaseController.php";
require_once __DIR__ . "/../config/conn.php";
require_once __DIR__ . "/../functions/dashboard.php";

class DashboardController extends BaseController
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
        $dashboard = getDashboardData($this->conn);

        // Total de registros
        $totalVulnerabilities = $dashboard["vulnerabilities"] ?? 0;
        $totalAssets = $dashboard["assets"] ?? 0;
        $totalUsers = $dashboard["users"] ?? 0;

        // Severidades consideradas críticas
        $criticalSeverities = ["crítica", "critica", "critical"];
        $totalCritical = 0;

        foreach (($dashboard["severity"] ?? []) as $item) {
            if (in_array(mb_strtolower($item["severity"]), $criticalSeverities, true)) {
                $totalCritical += (int) $item["total"];
            }
        }

        // Obtener activos agrupados por tipo
        $result = $this->conn->query("
            SELECT type, COUNT(*) AS total
            FROM asset
            GROUP BY type
            ORDER BY total DESC
        ");
        $assetTypes = $result->fetch_all(MYSQLI_ASSOC);

        // Obtener activos recientes
        $result = $this->conn->query("
            SELECT id, name, type, status
            FROM asset
            ORDER BY id DESC
            LIMIT 5
        ");
        $recentAssets = $result->fetch_all(MYSQLI_ASSOC);

        // Preparar datos de severidad para Chart.js
        $severityLabels = [];
        $severityValues = [];
        $severityColors = [];

        $severityColorMap = [
            "crítica" => "#ef4444",
            "critica" => "#ef4444",
            "critical" => "#ef4444",
            "alta" => "#fb923c",
            "high" => "#fb923c",
            "media" => "#facc15",
            "medium" => "#facc15",
            "baja" => "#55cf7b",
            "low" => "#55cf7b",
            "none" => "#cbd2df",
            "ninguna" => "#cbd2df"
        ];

        foreach (($dashboard["severity"] ?? []) as $item) {
            $label = $item["severity"];
            $normalized = mb_strtolower($label);

            $severityLabels[] = $label;
            $severityValues[] = (int) $item["total"];
            $severityColors[] = $severityColorMap[$normalized] ?? "#8b83a8";
        }

        // Preparar datos de activos
        $assetLabels = [];
        $assetValues = [];

        foreach ($assetTypes as $item) {
            $assetLabels[] = $item["type"];
            $assetValues[] = (int) $item["total"];
        }

        // Datos recientes
        $recentVulnerabilities = $dashboard["recent"] ?? [];

        $dashboardJsonData = [
            "severityLabels" => $severityLabels,
            "severityValues" => $severityValues,
            "severityColors" => $severityColors,
            "assetLabels" => $assetLabels,
            "assetValues" => $assetValues,
        ];

        $this->render("dashboard", [
            "activePage" => "dashboard.php",
            "totalVulnerabilities" => $totalVulnerabilities,
            "totalAssets" => $totalAssets,
            "totalUsers" => $totalUsers,
            "totalCritical" => $totalCritical,
            "severityLabels" => $severityLabels,
            "severityValues" => $severityValues,
            "severityColors" => $severityColors,
            "assetLabels" => $assetLabels,
            "assetValues" => $assetValues,
            "recentVulnerabilities" => $recentVulnerabilities,
            "recentAssets" => $recentAssets,
            "dashboardJsonData" => $dashboardJsonData,
        ]);
    }
}
