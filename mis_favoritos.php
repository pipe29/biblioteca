<?php

session_start();

if (!isset($_SESSION["usuario"])) {
    header("Location: login.php");
    exit;
}

$usuario = $_SESSION["usuario"];

$usuarioId = trim((string) ($usuario["id"] ?? ""));
$nombreUsuario = trim((string) ($usuario["nombre"] ?? "Usuario"));
$rolUsuario = trim((string) ($usuario["rol"] ?? "Usuario"));

if ($rolUsuario === "Administrador") {
    header("Location: dashboard.php");
    exit;
}

if ($usuarioId === "") {
    session_destroy();
    header("Location: login.php?error=sistema");
    exit;
}

require "config/conexion_mongodb.php";

$favoritos = [];
$error = "";

try {

    $favoritos = mongo_find(
        "favoritos",
        [
            "usuario_id" => $usuarioId
        ],
        [
            "sort" => [
                "fecha_creacion" => -1
            ]
        ]
    );

} catch (Throwable $e) {

    $error = "No fue posible cargar tus favoritos.";

    error_log(
        "Error en mis_favoritos.php: " .
        $e->getMessage()
    );
}

function escapar($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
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

    <title>Mis favoritos | Biblioteca Inteligente</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background: #f4f6f9;
            min-height: 100vh;
        }

        .navbar {
            background: #111827;
        }

        .encabezado {
            background: linear-gradient(
                135deg,
                #be123c,
                #e11d48
            );
            color: white;
            padding: 42px 0;
        }

        .card-favorito {
            border: none;
            border-radius: 18px;
            overflow: hidden;
            height: 100%;
            transition: transform .2s, box-shadow .2s;
        }

        .card-favorito:hover {
            transform: translateY(-5px);
            box-shadow: 0 14px 30px rgba(0, 0, 0, .13);
        }

        .portada,
        .portada-vacia {
            width: 100%;
            height: 330px;
        }

        .portada {
            object-fit: cover;
            background: #e5e7eb;
        }

        .portada-vacia {
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(
                135deg,
                #e5e7eb,
                #cbd5e1
            );
            font-size: 70px;
        }

        .codigo {
            display: inline-block;
            font-family: monospace;
            background: #fff1f2;
            color: #9f1239;
            border-radius: 7px;
            padding: 4px 8px;
            font-size: 13px;
        }

        footer {
            background: #111827;
            color: #d1d5db;
        }

    </style>

</head>

<body>

<nav class="navbar navbar-expand-lg navbar-dark">

    <div class="container">

        <a
            class="navbar-brand fw-bold"
            href="index.php"
        >
            📚 Biblioteca Inteligente
        </a>

        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#menuUsuario"
        >
            <span class="navbar-toggler-icon"></span>
        </button>

        <div
            class="collapse navbar-collapse"
            id="menuUsuario"
        >

            <ul class="navbar-nav ms-auto align-items-lg-center">

                <li class="nav-item">

                    <a
                        class="nav-link"
                        href="catalogo.php"
                    >
                        Catálogo
                    </a>

                </li>

                <li class="nav-item">

                    <a
                        class="nav-link"
                        href="mis_prestamos.php"
                    >
                        Mis préstamos
                    </a>

                </li>

                <li class="nav-item">

                    <a
                        class="nav-link active"
                        href="mis_favoritos.php"
                    >
                        Favoritos
                    </a>

                </li>

                <li class="nav-item">

                    <a
                        class="nav-link"
                        href="recomendaciones.php"
                    >
                        Recomendaciones
                    </a>

                </li>

                <li class="nav-item ms-lg-3">

                    <span class="navbar-text me-3">
                        Hola, <?= escapar($nombreUsuario) ?>
                    </span>

                </li>

                <li class="nav-item">

                    <a
                        class="btn btn-outline-light btn-sm"
                        href="logout.php"
                    >
                        Cerrar sesión
                    </a>

                </li>

            </ul>

        </div>

    </div>

</nav>

<section class="encabezado">

    <div class="container">

        <h1 class="fw-bold mb-2">
            ❤️ Mis favoritos
        </h1>

        <p class="mb-0 fs-5 opacity-75">
            Guarda los libros que deseas recordar o leer más adelante.
        </p>

    </div>

</section>

<main class="container py-5">

    <?php if ($error !== "") { ?>

        <div class="alert alert-danger">
            <?= escapar($error) ?>
        </div>

    <?php } ?>

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h2 class="fw-bold mb-0">
            Libros guardados
        </h2>

        <span class="text-muted">
            <?= count($favoritos) ?>
            favorito<?= count($favoritos) === 1 ? "" : "s" ?>
        </span>

    </div>

    <div class="row g-4">

        <?php if (empty($favoritos)) { ?>

            <div class="col-12">

                <div class="alert alert-info text-center py-4">

                    Todavía no tienes libros favoritos.

                    <br>

                    <a
                        href="catalogo.php"
                        class="btn btn-primary btn-sm mt-3"
                    >
                        Explorar catálogo
                    </a>

                </div>

            </div>

        <?php } ?>

        <?php foreach ($favoritos as $favorito) { ?>

            <?php

            $libroId = trim(
                (string) ($favorito->libro_id ?? "")
            );

            $codigo = trim(
                (string) ($favorito->libro_codigo ?? "")
            );

            $titulo = trim(
                (string) ($favorito->libro_titulo ?? "Sin título")
            );

            $autor = trim(
                (string) ($favorito->libro_autor ?? "Autor desconocido")
            );

            $categoria = trim(
                (string) ($favorito->libro_categoria ?? "Sin categoría")
            );

            $imagen = trim(
                (string) ($favorito->libro_imagen ?? "")
            );

            ?>

            <div class="col-sm-6 col-lg-4 col-xl-3">

                <div class="card card-favorito shadow-sm">

                    <?php if ($imagen !== "") { ?>

                        <img
                            src="<?= escapar($imagen) ?>"
                            class="card-img-top portada"
                            alt="Portada de <?= escapar($titulo) ?>"
                            loading="lazy"
                            onerror="
                                this.style.display='none';
                                this.nextElementSibling.style.display='flex';
                            "
                        >

                        <div
                            class="portada-vacia"
                            style="display:none;"
                        >
                            📚
                        </div>

                    <?php } else { ?>

                        <div class="portada-vacia">
                            📚
                        </div>

                    <?php } ?>

                    <div class="card-body d-flex flex-column">

                        <h5 class="fw-bold">
                            <?= escapar($titulo) ?>
                        </h5>

                        <p class="text-muted mb-2">
                            <?= escapar($autor) ?>
                        </p>

                        <?php if ($codigo !== "") { ?>

                            <p class="mb-2">

                                <span class="codigo">
                                    <?= escapar($codigo) ?>
                                </span>

                            </p>

                        <?php } ?>

                        <p class="small mb-3">

                            <strong>Categoría:</strong>

                            <?= escapar($categoria) ?>

                        </p>

                        <div class="mt-auto d-flex flex-wrap gap-2">

                            <?php if ($libroId !== "") { ?>

                                <a
                                    href="detalle_libro.php?id=<?= urlencode($libroId) ?>"
                                    class="btn btn-outline-primary btn-sm"
                                >
                                    Ver detalle
                                </a>

                                <a
                                    href="eliminar_favorito.php?id=<?= urlencode($libroId) ?>"
                                    class="btn btn-outline-danger btn-sm"
                                    onclick="return confirm('¿Quitar este libro de tus favoritos?');"
                                >
                                    Quitar
                                </a>

                            <?php } ?>

                        </div>

                    </div>

                </div>

            </div>

        <?php } ?>

    </div>

</main>

<footer class="py-4 mt-4">

    <div class="container text-center">

        <p class="mb-1">
            Biblioteca Inteligente
        </p>

        <small>
            MongoDB + Neo4j · <?= date("Y") ?>
        </small>

    </div>

</footer>

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>

</body>

</html>