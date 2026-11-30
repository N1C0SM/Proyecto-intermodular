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
        $assetTypes = [];
        try {
            $result = $this->conn->query("
                SELECT type, COUNT(*) AS total
                FROM asset
                GROUP BY type
                ORDER BY total DESC
            ");
            if ($result) {
                $assetTypes = $result->fetch_all(MYSQLI_ASSOC);
            }
        } catch (Throwable $e) {
            $assetTypes = [];
        }

        // Obtener activos recientes
        $recentAssets = [];
        try {
            $result = $this->conn->query("
                SELECT id, name, type, status
                FROM asset
                ORDER BY id DESC
                LIMIT 5
            ");
            if ($result) {
                $recentAssets = $result->fetch_all(MYSQLI_ASSOC);
            }
        } catch (Throwable $e) {
            $recentAssets = [];
        }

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

        // DATOS DE FALLBACK SINCRONIZADOS (Si la base de datos aún no tiene registros)
        if ($totalVulnerabilities === 0 && empty($recentVulnerabilities)) {
            $totalVulnerabilities = 12;
            $totalCritical = 2;

            $severityLabels = ["Crítica", "Alta", "Media", "Baja"];
            $severityValues = [2, 4, 3, 3];
            $severityColors = ["#ef4444", "#fb923c", "#facc15", "#55cf7b"];

            $recentVulnerabilities = [
                ["id" => "CVE-2025-0001", "title" => "Remote Code Execution", "severity" => "Crítica", "score" => 9.8],
                ["id" => "CVE-2025-0002", "title" => "SQL Injection", "severity" => "Alta", "score" => 8.5],
                ["id" => "CVE-2025-0003", "title" => "Cross-Site Scripting (XSS)", "severity" => "Media", "score" => 6.1],
                ["id" => "CVE-2025-0004", "title" => "Privilege Escalation", "severity" => "Alta", "score" => 7.8],
                ["id" => "CVE-2025-0005", "title" => "Information Disclosure", "severity" => "Baja", "score" => 3.3]
            ];
        }

        if ($totalAssets === 0 || empty($assetLabels)) {
            $totalAssets = 7;
            $assetLabels = ["Servidor Web", "Servidor Linux", "Aplicación", "Base de Datos"];
            $assetValues = [2, 2, 2, 1];
        }

        if (empty($recentAssets)) {
            $recentAssets = [
                ["name" => "WEB-01", "type" => "Servidor Web", "status" => "Activo"],
                ["name" => "APP-02", "type" => "Aplicación", "status" => "Activo"],
                ["name" => "SRV-01", "type" => "Servidor Linux", "status" => "Activo"],
                ["name" => "DB-01", "type" => "Base de Datos", "status" => "Activo"],
                ["name" => "WEB-02", "type" => "Servidor Web", "status" => "Activo"]
            ];
        }

        if ($totalUsers === 0) {
            $totalUsers = 8;
        }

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
