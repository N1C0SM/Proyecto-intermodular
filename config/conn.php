<?php

mysqli_report(MYSQLI_REPORT_OFF);

$host = getenv("DB_HOST") ?: "localhost";
$username = getenv("DB_USER") ?: "root";
$password = getenv("DB_PASSWORD") ?: "root";
$database = getenv("DB_NAME") ?: "VulnFollowUp";

$conn = null;

$attempts = [
    function() use ($host, $username, $password, $database) {
        return @new mysqli($host, $username, $password, $database);
    },
    function() use ($username, $password, $database) {
        $socket = "/Applications/MAMP/tmp/mysql/mysql.sock";
        if (file_exists($socket)) {
            return @new mysqli("localhost", $username, $password, $database, 0, $socket);
        }
        return null;
    },
    function() use ($username, $password, $database) {
        return @new mysqli("127.0.0.1", $username, $password, $database, 8889);
    },
    function() use ($username, $password, $database) {
        return @new mysqli("127.0.0.1", $username, $password, $database, 3306);
    }
];

foreach ($attempts as $attempt) {
    try {
        $candidate = $attempt();
        if ($candidate instanceof mysqli && !$candidate->connect_error) {
            $conn = $candidate;
            $conn->set_charset("utf8mb4");
            break;
        }
    } catch (Throwable $e) {
        // Continuar con el siguiente intento de conexión
    }
}

if (!$conn || $conn->connect_error) {
    error_log("Database connection error: " . ($conn ? $conn->connect_error : "No connection established"));
    if (!headers_sent()) {
        http_response_code(500);
    }
    exit("No se ha podido conectar con la base de datos.");
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
