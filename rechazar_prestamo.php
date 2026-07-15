<?php

session_start();

if (!isset($_SESSION["usuario"])) {
    header("Location: login.php");
    exit;
}

$rolUsuario = $_SESSION["usuario"]["rol"] ?? "Usuario";

if ($rolUsuario !== "Administrador") {
    header("Location: dashboard.php");
    exit;
}

require "config/conexion_mongodb.php";

$idTexto = trim($_GET["id"] ?? "");

if ($idTexto === "") {
    header("Location: prestamos.php");
    exit;
}

try {

    $prestamoId = new MongoDB\BSON\ObjectId($idTexto);

    $resultado = mongo_find(
        "prestamos",
        [
            "_id" => $prestamoId
        ],
        [
            "limit" => 1
        ]
    );

    if (empty($resultado)) {
        die("La solicitud no existe.");
    }

    $prestamo = $resultado[0];

    if (($prestamo->estado ?? "") !== "Solicitado") {
        die("Esta solicitud ya fue procesada.");
    }

    mongo_update(
        "prestamos",
        [
            "_id" => $prestamoId
        ],
        [
            "estado" => "Rechazado",
            "fecha_rechazo" => new MongoDB\BSON\UTCDateTime(),
            "fecha_actualizacion" => new MongoDB\BSON\UTCDateTime()
        ]
    );

    header("Location: prestamos.php?mensaje=rechazado");
    exit;

} catch (Throwable $e) {

    error_log(
        "Error al rechazar préstamo: " .
        $e->getMessage()
    );

    die(
        "No fue posible rechazar la solicitud."
    );
}