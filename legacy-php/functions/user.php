
<?php

function getAllUsers(mysqli $conn): array
{
    $sql = "
        SELECT
            id,
            name,
            email,
            avatar,
            active,
            CRATED_AT,
            UPDATED_AT,
            LAST_LOGIN
        FROM `user`
        ORDER BY id DESC
    ";

    $result = $conn->query($sql);

    return $result->fetch_all(MYSQLI_ASSOC);
}


function getUserById(mysqli $conn, int $id): ?array
{
    $sql = "
        SELECT id, name, email, avatar, active
        FROM `user`
        WHERE id = ?
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();

    return $stmt->get_result()->fetch_assoc() ?: null;
}


function getUsersCount(mysqli $conn): int
{
    $sql = "SELECT COUNT(*) AS total FROM `user`";

    return (int) $conn->query($sql)->fetch_assoc()["total"];
}
