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
    header("Location: catalogo.php");
    exit;
}

if ($usuarioId === "") {
    session_destroy();
    header("Location: login.php?error=sistema");
    exit;
}

require "config/conexion_mongodb.php";
require "config/funciones_neo4j.php";

$libroIdTexto = trim($_GET["id"] ?? "");

if ($libroIdTexto === "") {
    header("Location: catalogo.php");
    exit;
}

try {

    mongo_delete(
        "favoritos",
        [
            "usuario_id" => $usuarioId,
            "libro_id" => $libroIdTexto
        ]
    );

    neo4j_eliminar_favorito(
        $usuarioId,
        $libroIdTexto
    );

    header(
        "Location: detalle_libro.php?id=" .
        urlencode($libroIdTexto) .
        "&mensaje=favorito_eliminado"
    );
    exit;

} catch (Throwable $e) {

    error_log(
        "Error al eliminar favorito: " .
        $e->getMessage()
    );

    die("No fue posible eliminar el libro de favoritos.");
}