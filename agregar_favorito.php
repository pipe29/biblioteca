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

    $libroId = new MongoDB\BSON\ObjectId($libroIdTexto);

    $resultadoLibro = mongo_find(
        "libros",
        ["_id" => $libroId],
        ["limit" => 1]
    );

    if (empty($resultadoLibro)) {
        die("El libro no existe.");
    }

    $favoritoExistente = mongo_find(
        "favoritos",
        [
            "usuario_id" => $usuarioId,
            "libro_id" => $libroIdTexto
        ],
        ["limit" => 1]
    );

    if (!empty($favoritoExistente)) {
        header(
            "Location: detalle_libro.php?id=" .
            urlencode($libroIdTexto)
        );
        exit;
    }

    $libro = $resultadoLibro[0];

    $favorito = [
        "usuario_id" => $usuarioId,
        "libro_id" => $libroIdTexto,
        "libro_codigo" => trim((string) ($libro->codigo ?? "")),
        "libro_titulo" => trim((string) ($libro->titulo ?? "Sin título")),
        "libro_autor" => trim((string) ($libro->autor ?? "")),
        "libro_categoria" => trim((string) ($libro->categoria ?? "")),
        "libro_imagen" => trim((string) ($libro->imagen ?? "")),
        "fecha_creacion" => new MongoDB\BSON\UTCDateTime()
    ];

    mongo_insert("favoritos", $favorito);
    neo4j_sincronizar_usuario(
        $usuarioId,
        $usuario["nombre"] ?? "",
        $usuario["correo"] ?? ""
    );
    
    neo4j_sincronizar_libro(
        $libroIdTexto,
        $libro->codigo ?? "",
        $libro->isbn ?? "",
        $libro->titulo ?? "",
        $libro->autor ?? "",
        $libro->categoria ?? "",
        $libro->estado ?? "Disponible"
    );
    
    neo4j_agregar_favorito(
        $usuarioId,
        $libroIdTexto
    );

    header(
        "Location: detalle_libro.php?id=" .
        urlencode($libroIdTexto) .
        "&mensaje=favorito_agregado"
    );
    exit;

} catch (Throwable $e) {

    error_log(
        "Error al agregar favorito: " .
        $e->getMessage()
    );

    die("No fue posible agregar el libro a favoritos.");
}