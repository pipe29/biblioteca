<?php

session_start();

if (!isset($_SESSION["usuario"])) {
    header("Location: login.php");
    exit;
}

$usuario = $_SESSION["usuario"];

$usuarioId = trim((string) ($usuario["id"] ?? ""));
$rolUsuario = trim((string) ($usuario["rol"] ?? "Usuario"));

if ($rolUsuario === "Administrador") {
    header("Location: prestamos.php");
    exit;
}

if ($usuarioId === "") {
    session_destroy();
    header("Location: login.php?error=sistema");
    exit;
}

require "config/conexion_mongodb.php";

$idTexto = trim($_GET["id"] ?? "");

if ($idTexto === "") {
    header("Location: mis_prestamos.php");
    exit;
}

try {

    $prestamoId = new MongoDB\BSON\ObjectId($idTexto);

    $resultado = mongo_find(
        "prestamos",
        [
            "_id" => $prestamoId,
            "usuario_id" => $usuarioId
        ],
        [
            "limit" => 1
        ]
    );

    if (empty($resultado)) {
        die("El préstamo no existe o no te pertenece.");
    }

    $prestamo = $resultado[0];

    $estado = trim(
        (string) ($prestamo->estado ?? "")
    );

    if ($estado !== "Prestado") {
        die("Este préstamo no permite solicitar devolución.");
    }

    mongo_update(
        "prestamos",
        [
            "_id" => $prestamoId
        ],
        [
            "estado" => "Devolución solicitada",
            "fecha_solicitud_devolucion" =>
                new MongoDB\BSON\UTCDateTime(),
            "fecha_actualizacion" =>
                new MongoDB\BSON\UTCDateTime()
        ]
    );

    header(
        "Location: mis_prestamos.php?mensaje=devolucion_solicitada"
    );
    exit;

} catch (Throwable $e) {

    error_log(
        "Error solicitando devolución: " .
        $e->getMessage()
    );

    die("No fue posible solicitar la devolución.");
}