<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = "localhost";
$user = "root";
$password = "";
$db = "barberapp";

try {
    $conexion = new mysqli($host, $user, $password, $db);
    $conexion->set_charset("utf8mb4"); 
} catch (Exception $e) {
    echo "Error de conexión: " . $e->getMessage();
    exit;
}