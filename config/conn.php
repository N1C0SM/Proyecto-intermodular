<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = getenv("DB_HOST") ?: "localhost";
$username = getenv("DB_USER") ?: "root";
$password = getenv("DB_PASSWORD") ?: "root";
$database = getenv("DB_NAME") ?: "VulnFollowUp";
$port = (int) (getenv("DB_PORT") ?: 3306);
$socket = getenv("DB_SOCKET") ?: (file_exists("/Applications/MAMP/tmp/mysql/mysql.sock") ? "/Applications/MAMP/tmp/mysql/mysql.sock" : null);

try {
    if ($socket && $host === "localhost") {
        $conn = new mysqli($host, $username, $password, $database, $port, $socket);
    } else {
        $conn = new mysqli($host, $username, $password, $database, $port);
    }

    $conn->set_charset("utf8mb4");

} catch (mysqli_sql_exception $e) {
    error_log("Database connection error: " . $e->getMessage());

    if (!headers_sent()) {
        http_response_code(500);
    }
    exit("No se ha podido conectar con la base de datos.");
}
