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
    header("Location: libros.php");
    exit;
}

try {

    $objectId = new MongoDB\BSON\ObjectId($idTexto);

    $resultado = mongo_find(
        "libros",
        [
            "_id" => $objectId
        ],
        [
            "limit" => 1
        ]
    );

    if (empty($resultado)) {

        header("Location: libros.php");
        exit;

    }

    $libro = $resultado[0];

    $imagen = "";

    if (isset($libro->imagen)) {
        $imagen = trim((string)$libro->imagen);
    }

    mongo_delete(
        "libros",
        [
            "_id" => $objectId
        ]
    );

    if (
        $imagen !== "" &&
        strpos($imagen, "uploads/libros/") === 0
    ) {

        $rutaImagen = __DIR__ . "/" . $imagen;

        if (file_exists($rutaImagen)) {
            unlink($rutaImagen);
        }

    }

    header("Location: libros.php?mensaje=eliminado");
    exit;

} catch (Throwable $e) {

    error_log(
        "Error eliminando libro: " .
        $e->getMessage()
    );

    die(
        "No fue posible eliminar el libro."
    );

}