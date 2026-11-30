
<?php

function getAllAuditLogs(
    mysqli $conn,
    string $search = "",
    string $entityType = "",
    string $action = ""
): array {

    $sql = "
        SELECT
            a.id,
            a.user_id,
            u.name AS user_name,
            a.action,
            a.entity_type,
            a.entity_id,
            a.details,
            a.created_at
        FROM audit_log a
        LEFT JOIN `user` u ON a.user_id = u.id
        WHERE 1 = 1
    ";

    $params = [];
    $types = "";

    if ($search !== "") {
        $sql .= "
            AND (
                u.name LIKE ?
                OR a.action LIKE ?
                OR a.entity_type LIKE ?
                OR a.details LIKE ?
            )
        ";

        $value = "%{$search}%";

        $params[] = $value;
        $params[] = $value;
        $params[] = $value;
        $params[] = $value;

        $types .= "ssss";
    }

    if ($entityType !== "") {
        $sql .= " AND a.entity_type = ?";
        $params[] = $entityType;
        $types .= "s";
    }

    if ($action !== "") {
        $sql .= " AND a.action = ?";
        $params[] = $action;
        $types .= "s";
    }

    $sql .= " ORDER BY a.created_at DESC, a.id DESC";

    $stmt = $conn->prepare($sql);

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();

    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}


function getTotalAuditLogs(mysqli $conn): int
{
    $result = $conn->query("
        SELECT COUNT(*) AS total
        FROM audit_log
    ");

    return (int) $result->fetch_assoc()["total"];
}


function getAuditEntityTypes(mysqli $conn): array
{
    $result = $conn->query("
        SELECT DISTINCT entity_type
        FROM audit_log
        ORDER BY entity_type ASC
    ");

    return $result->fetch_all(MYSQLI_ASSOC);
}


function getAuditActions(mysqli $conn): array
{
    $result = $conn->query("
        SELECT DISTINCT action
        FROM audit_log
        ORDER BY action ASC
    ");

    return $result->fetch_all(MYSQLI_ASSOC);
}
