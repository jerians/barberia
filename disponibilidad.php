<?php
// responde en JSON si el barbero esta libre (lo usa fetch en citas.php)
session_start();
require_once "funciones.php";

header("Content-Type: application/json; charset=utf-8");

if (!isset($_SESSION["usuario"])) {
    echo json_encode(array("libre" => false, "mensaje" => "Debe iniciar sesión."));
    exit;
}

$libre = barberoLibre($conexion, $_GET["barbero"], $_GET["servicio"], $_GET["fecha"], $_GET["hora"], $_GET["id"]);

if ($libre) {
    echo json_encode(array("libre" => true, "mensaje" => "El barbero está disponible en ese horario."));
} else {
    echo json_encode(array("libre" => false, "mensaje" => "El barbero ya tiene una cita que choca con ese horario."));
}