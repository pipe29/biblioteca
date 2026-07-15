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
require "config/funciones_neo4j.php";

$idTexto = trim($_GET["id"] ?? "");

if ($idTexto === "") {
    header("Location: prestamos.php");
    exit;
}

try {

    /*
    |--------------------------------------------------------------------------
    | BUSCAR PRÉSTAMO
    |--------------------------------------------------------------------------
    */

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
        die("El préstamo no existe.");
    }

    $prestamo = $resultadoPrestamo[0];

    $estado = trim(
        (string) ($prestamo->estado ?? "")
    );

    if (
        $estado !== "Prestado" &&
        $estado !== "Atrasado" &&
        $estado !== "Aprobado"
    ) {
        die("Este préstamo no puede devolverse.");
    }

    /*
    |--------------------------------------------------------------------------
    | OBTENER USUARIO Y LIBRO
    |--------------------------------------------------------------------------
    */

    $usuarioId = trim(
        (string) ($prestamo->usuario_id ?? "")
    );

    $usuarioNombre = trim(
        (string) ($prestamo->usuario_nombre ?? "")
    );

    $usuarioCorreo = trim(
        (string) ($prestamo->usuario_correo ?? "")
    );

    $libroIdTexto = trim(
        (string) ($prestamo->libro_id ?? "")
    );

    if ($usuarioId === "") {
        die("El préstamo no tiene un usuario asociado.");
    }

    if ($libroIdTexto === "") {
        die("El préstamo no tiene un libro asociado.");
    }

    $libroId = new MongoDB\BSON\ObjectId(
        $libroIdTexto
    );

    /*
    |--------------------------------------------------------------------------
    | BUSCAR LIBRO
    |--------------------------------------------------------------------------
    */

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
        die("El libro asociado no existe.");
    }

    $libro = $resultadoLibro[0];

    $libroCodigo = trim(
        (string) ($libro->codigo ?? "")
    );

    $libroIsbn = trim(
        (string) ($libro->isbn ?? "")
    );

    $libroTitulo = trim(
        (string) ($libro->titulo ?? "Sin título")
    );

    $libroAutor = trim(
        (string) ($libro->autor ?? "")
    );

    $libroCategoria = trim(
        (string) ($libro->categoria ?? "")
    );

    /*
    |--------------------------------------------------------------------------
    | REGISTRAR DEVOLUCIÓN EN MONGODB
    |--------------------------------------------------------------------------
    */

    $fechaDevolucion =
        new MongoDB\BSON\UTCDateTime();

    mongo_update(
        "prestamos",
        [
            "_id" => $prestamoId
        ],
        [
            "estado" => "Devuelto",

            "fecha_devolucion" =>
                $fechaDevolucion,

            "fecha_actualizacion" =>
                new MongoDB\BSON\UTCDateTime()
        ]
    );

    mongo_update(
        "libros",
        [
            "_id" => $libroId
        ],
        [
            "estado" => "Disponible",

            "fecha_actualizacion" =>
                new MongoDB\BSON\UTCDateTime()
        ]
    );

    /*
    |--------------------------------------------------------------------------
    | SINCRONIZAR CON NEO4J
    |--------------------------------------------------------------------------
    */

    neo4j_sincronizar_usuario(
        $usuarioId,
        $usuarioNombre,
        $usuarioCorreo
    );

    neo4j_sincronizar_libro(
        $libroIdTexto,
        $libroCodigo,
        $libroIsbn,
        $libroTitulo,
        $libroAutor,
        $libroCategoria,
        "Disponible"
    );

    neo4j_registrar_lectura(
        $usuarioId,
        $libroIdTexto
    );

    header(
        "Location: prestamos.php?mensaje=devuelto"
    );

    exit;

} catch (Throwable $e) {

    error_log(
        "Error al registrar devolución: " .
        $e->getMessage()
    );

    die(
        "No fue posible registrar la devolución: " .
        $e->getMessage()
    );
}