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

    $resultadoPrestamo = mongo_find(
        "prestamos",
        [
            "_id" => $prestamoId
        ],
        [
            "limit" => 1
        ]
    );

    if (empty($resultadoPrestamo)) {
        die("La solicitud de préstamo no existe.");
    }

    $prestamo = $resultadoPrestamo[0];

    $estadoPrestamo = $prestamo->estado ?? "";

    if ($estadoPrestamo !== "Solicitado") {
        die("Esta solicitud ya fue procesada.");
    }

    $libroIdTexto = trim((string) ($prestamo->libro_id ?? ""));

    if ($libroIdTexto === "") {
        die("La solicitud no tiene un libro asociado.");
    }

    $libroId = new MongoDB\BSON\ObjectId($libroIdTexto);

    $resultadoLibro = mongo_find(
        "libros",
        [
            "_id" => $libroId
        ],
        [
            "limit" => 1
        ]
    );

    if (empty($resultadoLibro)) {
        die("El libro asociado ya no existe.");
    }

    $libro = $resultadoLibro[0];

    $estadoLibro = $libro->estado ?? "No disponible";

    if ($estadoLibro !== "Disponible") {
        die("El libro ya no se encuentra disponible.");
    }

    $fechaAprobacion = new DateTime(
        "now",
        new DateTimeZone("America/Santiago")
    );

    $fechaLimite = clone $fechaAprobacion;
    $fechaLimite->modify("+15 days");

    $fechaAprobacionMongo = new MongoDB\BSON\UTCDateTime(
        $fechaAprobacion->getTimestamp() * 1000
    );

    $fechaLimiteMongo = new MongoDB\BSON\UTCDateTime(
        $fechaLimite->getTimestamp() * 1000
    );

    mongo_update(
        "prestamos",
        [
            "_id" => $prestamoId
        ],
        [
            "estado" => "Prestado",
            "fecha_aprobacion" => $fechaAprobacionMongo,
            "fecha_limite" => $fechaLimiteMongo,
            "fecha_actualizacion" => new MongoDB\BSON\UTCDateTime()
        ]
    );

    mongo_update(
        "libros",
        [
            "_id" => $libroId
        ],
        [
            "estado" => "Prestado",
            "fecha_actualizacion" => new MongoDB\BSON\UTCDateTime()
        ]
    );

    header("Location: prestamos.php?mensaje=aprobado");
    exit;

} catch (Throwable $e) {

    error_log(
        "Error al aprobar préstamo: " .
        $e->getMessage()
    );

    die(
        "No fue posible aprobar el préstamo: " .
        $e->getMessage()
    );
}