<?php

session_start();

if (!isset($_SESSION["usuario"])) {
    header("Location: login.php");
    exit;
}

$usuarioSesion = $_SESSION["usuario"];

$usuarioId = trim(
    (string) ($usuarioSesion["id"] ?? "")
);

$usuarioNombre = trim(
    (string) ($usuarioSesion["nombre"] ?? "")
);

$usuarioCorreo = trim(
    (string) ($usuarioSesion["correo"] ?? "")
);

$rolUsuario = trim(
    (string) ($usuarioSesion["rol"] ?? "Usuario")
);

if ($rolUsuario === "Administrador") {
    header("Location: catalogo.php");
    exit;
}

require "config/conexion_mongodb.php";
require "config/funciones_neo4j.php";

$idLibroTexto = trim($_GET["id"] ?? "");

if ($idLibroTexto === "") {
    header("Location: catalogo.php");
    exit;
}

if (
    $usuarioId === "" ||
    $usuarioNombre === "" ||
    $usuarioCorreo === ""
) {
    session_destroy();
    header("Location: login.php?error=sistema");
    exit;
}

try {

    /*
    |--------------------------------------------------------------------------
    | BUSCAR LIBRO EN MONGODB
    |--------------------------------------------------------------------------
    */

    $libroId = new MongoDB\BSON\ObjectId(
        $idLibroTexto
    );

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
        die("El libro solicitado no existe.");
    }

    $libro = $resultadoLibro[0];

    $estadoLibro = trim(
        (string) (
            $libro->estado
            ?? "No disponible"
        )
    );

    if ($estadoLibro !== "Disponible") {

        header(
            "Location: catalogo.php?mensaje=no_disponible"
        );

        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | EVITAR SOLICITUDES DUPLICADAS
    |--------------------------------------------------------------------------
    */

    $prestamosExistentes = mongo_find(
        "prestamos",
        [
            "usuario_id" => $usuarioId,
            "libro_id" => $idLibroTexto,
            "estado" => [
                '$in' => [
                    "Solicitado",
                    "Aprobado",
                    "Prestado",
                    "Atrasado"
                ]
            ]
        ],
        [
            "limit" => 1
        ]
    );

    if (!empty($prestamosExistentes)) {

        header(
            "Location: catalogo.php?mensaje=duplicado"
        );

        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | PREPARAR DATOS DEL LIBRO
    |--------------------------------------------------------------------------
    */

    $libroCodigo = trim(
        (string) (
            $libro->codigo
            ?? ""
        )
    );

    $libroIsbn = trim(
        (string) (
            $libro->isbn
            ?? ""
        )
    );

    $libroTitulo = trim(
        (string) (
            $libro->titulo
            ?? "Sin título"
        )
    );

    $libroAutor = trim(
        (string) (
            $libro->autor
            ?? ""
        )
    );

    $libroCategoria = trim(
        (string) (
            $libro->categoria
            ?? ""
        )
    );

    $libroImagen = trim(
        (string) (
            $libro->imagen
            ?? ""
        )
    );

    /*
    |--------------------------------------------------------------------------
    | CREAR SOLICITUD EN MONGODB
    |--------------------------------------------------------------------------
    */

    $prestamo = [
        "usuario_id" => $usuarioId,
        "usuario_nombre" => $usuarioNombre,
        "usuario_correo" => $usuarioCorreo,

        "libro_id" => $idLibroTexto,
        "libro_codigo" => $libroCodigo,
        "libro_titulo" => $libroTitulo,
        "libro_autor" => $libroAutor,
        "libro_categoria" => $libroCategoria,
        "libro_imagen" => $libroImagen,

        "estado" => "Solicitado",

        "fecha_solicitud" =>
            new MongoDB\BSON\UTCDateTime(),

        "fecha_aprobacion" => null,
        "fecha_limite" => null,
        "fecha_devolucion" => null,
        "fecha_rechazo" => null,

        "fecha_actualizacion" =>
            new MongoDB\BSON\UTCDateTime()
    ];

    mongo_insert(
        "prestamos",
        $prestamo
    );

    /*
    |--------------------------------------------------------------------------
    | SINCRONIZAR CON NEO4J
    |--------------------------------------------------------------------------
    |
    | MongoDB sigue siendo la base principal.
    | Si Neo4j falla, las funciones registran el error,
    | pero no interrumpen la solicitud.
    |
    */

    neo4j_sincronizar_usuario(
        $usuarioId,
        $usuarioNombre,
        $usuarioCorreo
    );

    neo4j_sincronizar_libro(
        $idLibroTexto,
        $libroCodigo,
        $libroIsbn,
        $libroTitulo,
        $libroAutor,
        $libroCategoria,
        $estadoLibro
    );

    neo4j_registrar_solicitud(
        $usuarioId,
        $idLibroTexto
    );

    header(
        "Location: catalogo.php?mensaje=solicitado"
    );

    exit;

} catch (MongoDB\Driver\Exception\Exception $e) {

    error_log(
        "Error MongoDB al solicitar préstamo: " .
        $e->getMessage()
    );

    die(
        "No fue posible registrar la solicitud."
    );

} catch (Throwable $e) {

    error_log(
        "Error al solicitar préstamo: " .
        $e->getMessage()
    );

    die(
        "No fue posible registrar la solicitud."
    );
}