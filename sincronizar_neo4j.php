<?php

error_reporting(E_ALL);
ini_set("display_errors", "1");

session_start();

if (!isset($_SESSION["usuario"])) {
    header("Location: login.php");
    exit;
}

$rolUsuario = $_SESSION["usuario"]["rol"] ?? "Usuario";

if ($rolUsuario !== "Administrador") {
    die("Solo el administrador puede ejecutar esta sincronización.");
}

require "config/conexion_mongodb.php";
require "config/funciones_neo4j.php";

try {

    $libros = mongo_find("libros");
    $usuarios = mongo_find("usuarios");
    $prestamos = mongo_find("prestamos");
    $favoritos = mongo_find("favoritos");
    $resenas = mongo_find("resenas");

    $totalLibros = 0;
    $totalUsuarios = 0;
    $totalSolicitudes = 0;
    $totalLecturas = 0;
    $totalFavoritos = 0;
    $totalCalificaciones = 0;

    /*
    |--------------------------------------------------------------------------
    | SINCRONIZAR USUARIOS
    |--------------------------------------------------------------------------
    */

    foreach ($usuarios as $usuario) {

        $usuarioId = isset($usuario->_id)
            ? (string) $usuario->_id
            : "";

        if ($usuarioId === "") {
            continue;
        }

        neo4j_sincronizar_usuario(
            $usuarioId,
            $usuario->nombre ?? "",
            $usuario->correo ?? ""
        );

        $totalUsuarios++;
    }

    /*
    |--------------------------------------------------------------------------
    | SINCRONIZAR LIBROS, AUTORES Y CATEGORÍAS
    |--------------------------------------------------------------------------
    */

    foreach ($libros as $libro) {

        $libroId = isset($libro->_id)
            ? (string) $libro->_id
            : "";

        if ($libroId === "") {
            continue;
        }

        neo4j_sincronizar_libro(
            $libroId,
            $libro->codigo ?? "",
            $libro->isbn ?? "",
            $libro->titulo ?? "",
            $libro->autor ?? "",
            $libro->categoria ?? "",
            $libro->estado ?? "No disponible"
        );

        $totalLibros++;
    }

    /*
    |--------------------------------------------------------------------------
    | SINCRONIZAR PRÉSTAMOS
    |--------------------------------------------------------------------------
    */

    foreach ($prestamos as $prestamo) {

        $usuarioId = trim(
            (string) ($prestamo->usuario_id ?? "")
        );

        $libroId = trim(
            (string) ($prestamo->libro_id ?? "")
        );

        $estado = trim(
            (string) ($prestamo->estado ?? "")
        );

        if ($usuarioId === "" || $libroId === "") {
            continue;
        }

        if (
            in_array(
                $estado,
                [
                    "Solicitado",
                    "Aprobado",
                    "Prestado",
                    "Atrasado",
                    "Devuelto"
                ],
                true
            )
        ) {
            neo4j_registrar_solicitud(
                $usuarioId,
                $libroId
            );

            $totalSolicitudes++;
        }

        if ($estado === "Devuelto") {

            neo4j_registrar_lectura(
                $usuarioId,
                $libroId
            );

            $totalLecturas++;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SINCRONIZAR FAVORITOS
    |--------------------------------------------------------------------------
    */

    foreach ($favoritos as $favorito) {

        $usuarioId = trim(
            (string) ($favorito->usuario_id ?? "")
        );

        $libroId = trim(
            (string) ($favorito->libro_id ?? "")
        );

        if ($usuarioId === "" || $libroId === "") {
            continue;
        }

        neo4j_agregar_favorito(
            $usuarioId,
            $libroId
        );

        $totalFavoritos++;
    }

    /*
    |--------------------------------------------------------------------------
    | SINCRONIZAR CALIFICACIONES
    |--------------------------------------------------------------------------
    */

    foreach ($resenas as $resena) {

        $usuarioId = trim(
            (string) ($resena->usuario_id ?? "")
        );

        $libroId = trim(
            (string) ($resena->libro_id ?? "")
        );

        $calificacion = (int) (
            $resena->calificacion ?? 0
        );

        if (
            $usuarioId === "" ||
            $libroId === "" ||
            $calificacion < 1 ||
            $calificacion > 5
        ) {
            continue;
        }

        neo4j_registrar_calificacion(
            $usuarioId,
            $libroId,
            $calificacion
        );

        $totalCalificaciones++;
    }

    ?>

    <!DOCTYPE html>
    <html lang="es">

    <head>

        <meta charset="UTF-8">

        <meta
            name="viewport"
            content="width=device-width, initial-scale=1.0"
        >

        <title>Sincronización Neo4j</title>

        <link
            href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
            rel="stylesheet"
        >

    </head>

    <body class="bg-light">

    <div class="container py-5">

        <div class="card shadow border-0">

            <div class="card-body p-5">

                <h1 class="text-success mb-4">
                    Sincronización completada
                </h1>

                <p>
                    Los datos de MongoDB fueron enviados a Neo4j.
                </p>

                <table class="table table-bordered">

                    <tr>
                        <th>Usuarios sincronizados</th>
                        <td><?= $totalUsuarios ?></td>
                    </tr>

                    <tr>
                        <th>Libros sincronizados</th>
                        <td><?= $totalLibros ?></td>
                    </tr>

                    <tr>
                        <th>Solicitudes sincronizadas</th>
                        <td><?= $totalSolicitudes ?></td>
                    </tr>

                    <tr>
                        <th>Lecturas sincronizadas</th>
                        <td><?= $totalLecturas ?></td>
                    </tr>

                    <tr>
                        <th>Favoritos sincronizados</th>
                        <td><?= $totalFavoritos ?></td>
                    </tr>

                    <tr>
                        <th>Calificaciones sincronizadas</th>
                        <td><?= $totalCalificaciones ?></td>
                    </tr>

                </table>

                <div class="alert alert-warning">
                    Por seguridad, elimina este archivo después de usarlo.
                </div>

                <a
                    href="dashboard.php"
                    class="btn btn-primary"
                >
                    Volver al panel
                </a>

            </div>

        </div>

    </div>

    </body>

    </html>

    <?php

} catch (Throwable $e) {

    error_log(
        "Error sincronizando Neo4j: " .
        $e->getMessage()
    );

    die(
        "No fue posible sincronizar Neo4j: " .
        htmlspecialchars(
            $e->getMessage(),
            ENT_QUOTES,
            "UTF-8"
        )
    );
}