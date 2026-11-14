
<?php

function getAllAssets(mysqli $conn, string $search = "", string $type = "", string $status = ""): array
{
    $sql = "
        SELECT id, name, type, vulnerabilty_affects, status
        FROM asset
        WHERE 1 = 1
    ";

    $params = [];
    $types = "";

    if ($search !== "") {
        $sql .= " AND (name LIKE ? OR type LIKE ?)";
        $value = "%{$search}%";

        $params[] = $value;
        $params[] = $value;
        $types .= "ss";
    }

    if ($type !== "") {
        $sql .= " AND type = ?";
        $params[] = $type;
        $types .= "s";
    }

    if ($status !== "") {
        $sql .= " AND status = ?";
        $params[] = $status;
        $types .= "s";
    }

    $sql .= " ORDER BY id DESC";

    $stmt = $conn->prepare($sql);

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();

    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}


function getAssetTypes(mysqli $conn): array
{
    $result = $conn->query("
        SELECT DISTINCT type
        FROM asset
        ORDER BY type ASC
    ");

    return $result->fetch_all(MYSQLI_ASSOC);
}


function getAssetStatuses(mysqli $conn): array
{
    $result = $conn->query("
        SELECT DISTINCT status
        FROM asset
        ORDER BY status ASC
    ");

    return $result->fetch_all(MYSQLI_ASSOC);
}


function getTotalAssets(mysqli $conn): int
{
    $result = $conn->query("
        SELECT COUNT(*) AS total
        FROM asset
    ");

    return (int) $result->fetch_assoc()["total"];
}
