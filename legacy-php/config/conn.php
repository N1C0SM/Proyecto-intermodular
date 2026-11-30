<?php

mysqli_report(MYSQLI_REPORT_OFF);

$config = require __DIR__ . '/config.php';

$host = $config['DB_HOST'];
$username = $config['DB_USER'];
$password = $config['DB_PASSWORD'];
$database = $config['DB_NAME'];

function connectDatabase() {
    global $host, $username, $password, $database;

    $conn = new mysqli($host, $username, $password, $database);

    if ($conn->connect_error) {
        error_log($conn->connect_error);
        die("Error de conexión con la base de datos.");
    }

    $conn->set_charset("utf8mb4");

    return $conn;
}

$conn = connectDatabase();