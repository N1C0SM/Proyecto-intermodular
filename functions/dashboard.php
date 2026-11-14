
<?php

function getDashboardData(mysqli $conn): array
{
    $data = [];

    // Total de vulnerabilidades
    $data["vulnerabilities"] = (int) $conn
        ->query("SELECT COUNT(*) AS total FROM vulnerability")
        ->fetch_assoc()["total"];

    // Vulnerabilidades críticas
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM vulnerability
        WHERE severity = ?
    ");

    $critical = "Crítica";

    $stmt->bind_param("s", $critical);
    $stmt->execute();

    $data["critical"] = (int) $stmt
        ->get_result()
        ->fetch_assoc()["total"];

    // Total de activos
    $data["assets"] = (int) $conn
        ->query("SELECT COUNT(*) AS total FROM asset")
        ->fetch_assoc()["total"];

    // Total de usuarios
    $data["users"] = (int) $conn
        ->query("SELECT COUNT(*) AS total FROM `user`")
        ->fetch_assoc()["total"];

    // Vulnerabilidades agrupadas por severidad
    $result = $conn->query("
        SELECT severity, COUNT(*) AS total
        FROM vulnerability
        GROUP BY severity
    ");

    $data["severity"] = $result->fetch_all(MYSQLI_ASSOC);

    // Últimas vulnerabilidades
    $result = $conn->query("
        SELECT id, title, score, severity, created_at
        FROM vulnerability
        ORDER BY created_at DESC
        LIMIT 5
    ");

    $data["recent"] = $result->fetch_all(MYSQLI_ASSOC);

    return $data;
}
