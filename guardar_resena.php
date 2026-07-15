<?php

session_start();

if (!isset($_SESSION["usuario"])) {
    header("Location: login.php");
    exit;
}

$usuario = $_SESSION["usuario"];

$usuarioId = trim((string) ($usuario["id"] ?? ""));
$usuarioNombre = trim((string) ($usuario["nombre"] ?? "Usuario"));
$usuarioCorreo = trim((string) ($usuario["correo"] ?? ""));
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

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: catalogo.php");
    exit;
}

$libroIdTexto = trim($_POST["libro_id"] ?? "");
$calificacion = (int) ($_POST["calificacion"] ?? 0);
$comentario = trim($_POST["comentario"] ?? "");

if ($libroIdTexto === "") {
    header("Location: catalogo.php");
    exit;
}

if ($calificacion < 1 || $calificacion > 5) {
    header(
        "Location: detalle_libro.php?id=" .
        urlencode($libroIdTexto) .
        "&error=calificacion#resenas"
    );
    exit;
}

if ($comentario === "") {
    header(
        "Location: detalle_libro.php?id=" .
        urlencode($libroIdTexto) .
        "&error=comentario#resenas"
    );
    exit;
}

if (mb_strlen($comentario, "UTF-8") > 1500) {
    header(
        "Location: detalle_libro.php?id=" .
        urlencode($libroIdTexto) .
        "&error=comentario_largo#resenas"
    );
    exit;
}

try {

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
        die("El libro no existe.");
    }

    $prestamosDevueltos = mongo_find(
        "prestamos",
        [
            "usuario_id" => $usuarioId,
            "libro_id" => $libroIdTexto,
            "estado" => "Devuelto"
        ],
        [
            "limit" => 1
        ]
    );

    if (empty($prestamosDevueltos)) {
        header(
            "Location: detalle_libro.php?id=" .
            urlencode($libroIdTexto) .
            "&error=sin_prestamo#resenas"
        );
        exit;
    }

    $resenaExistente = mongo_find(
        "resenas",
        [
            "usuario_id" => $usuarioId,
            "libro_id" => $libroIdTexto
        ],
        [
            "limit" => 1
        ]
    );

    if (!empty($resenaExistente)) {
        header(
            "Location: detalle_libro.php?id=" .
            urlencode($libroIdTexto) .
            "&error=duplicada#resenas"
        );
        exit;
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

    $libroEstado = trim(
        (string) ($libro->estado ?? "No disponible")
    );

    $resena = [
        "usuario_id" => $usuarioId,
        "usuario_nombre" => $usuarioNombre,

        "libro_id" => $libroIdTexto,
        "libro_codigo" => $libroCodigo,
        "libro_titulo" => $libroTitulo,
        "libro_autor" => $libroAutor,
        "libro_categoria" => $libroCategoria,

        "calificacion" => $calificacion,
        "comentario" => $comentario,

        "estado" => "Publicada",

        "fecha_creacion" =>
            new MongoDB\BSON\UTCDateTime(),

        "fecha_actualizacion" =>
            new MongoDB\BSON\UTCDateTime()
    ];

    mongo_insert(
        "resenas",
        $resena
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
        $libroEstado
    );

    neo4j_registrar_calificacion(
        $usuarioId,
        $libroIdTexto,
        $calificacion
    );

    header(
        "Location: detalle_libro.php?id=" .
        urlencode($libroIdTexto) .
        "&mensaje=resena_creada#resenas"
    );
    exit;

} catch (Throwable $e) {

    error_log(
        "Error al guardar reseña: " .
        $e->getMessage()
    );

    header(
        "Location: detalle_libro.php?id=" .
        urlencode($libroIdTexto) .
        "&error=sistema#resenas"
    );
    exit;
}