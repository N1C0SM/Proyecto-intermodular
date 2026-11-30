
<?php

function getAllVulnerabilities(mysqli $conn): array
{
    $sql = "SELECT * FROM vulnerability ORDER BY created_at DESC";

    $result = $conn->query($sql);

    return $result->fetch_all(MYSQLI_ASSOC);
}


function getVulnerabilityById(mysqli $conn, int $id): ?array
{
    $sql = "SELECT * FROM vulnerability WHERE id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $result = $stmt->get_result();

    return $result->fetch_assoc() ?: null;
}


function getVulnerabilitiesCount(mysqli $conn): int
{
    $sql = "SELECT COUNT(*) AS total FROM vulnerability";

    return (int) $conn->query($sql)->fetch_assoc()["total"];
}


function getVulnerabilitiesBySeverity(mysqli $conn): array
{
    $sql = "
        SELECT severity, COUNT(*) AS total
        FROM vulnerability
        GROUP BY severity
    ";

    $result = $conn->query($sql);

    return $result->fetch_all(MYSQLI_ASSOC);
}


function createVulnerability(
    mysqli $conn,
    int $id,
    string $title,
    string $description,
    string $type,
    string $source,
    string $version,
    float $score,
    string $severity,
    string $evaluatedBy
): bool {

    $sql = "
        INSERT INTO vulnerability (
            id, title, description, type, source,
            published_date, created_at, updated_at,
            version, score, severity, evaluated_by
        )
        VALUES (?, ?, ?, ?, ?, NULL, NOW(), NOW(), ?, ?, ?, ?)
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "isssssdss",
        $id,
        $title,
        $description,
        $type,
        $source,
        $version,
        $score,
        $severity,
        $evaluatedBy
    );

    return $stmt->execute();
}
