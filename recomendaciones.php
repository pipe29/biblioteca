<?php

session_start();

if (!isset($_SESSION["usuario"])) {
    header("Location: login.php");
    exit;
}

$usuario = $_SESSION["usuario"];

$usuarioId = trim(
    (string) ($usuario["id"] ?? "")
);

$nombreUsuario = trim(
    (string) ($usuario["nombre"] ?? "Usuario")
);

$rolUsuario = trim(
    (string) ($usuario["rol"] ?? "Usuario")
);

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
require "config/recomendador_neo4j.php";

$recomendaciones = [];
$librosRecomendados = [];
$error = "";

function escapar($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

function claseEstadoRecomendacion($estado)
{
    if ($estado === "Disponible") {
        return "estado-disponible";
    }

    if ($estado === "Prestado") {
        return "estado-prestado";
    }

    return "estado-no-disponible";
}

function iconoEstadoRecomendacion($estado)
{
    if ($estado === "Disponible") {
        return "🟢";
    }

    if ($estado === "Prestado") {
        return "🟡";
    }

    return "🔴";
}

function resumenRecomendacion($texto, $limite = 130)
{
    $texto = trim((string) $texto);

    if ($texto === "") {
        return "";
    }

    return mb_strimwidth(
        $texto,
        0,
        $limite,
        "...",
        "UTF-8"
    );
}

try {

    /*
    |--------------------------------------------------------------------------
    | OBTENER RECOMENDACIONES DESDE NEO4J
    |--------------------------------------------------------------------------
    */

    $recomendaciones = neo4j_obtener_recomendaciones(
        $usuarioId,
        12
    );

    /*
    |--------------------------------------------------------------------------
    | COMPLETAR INFORMACIÓN DESDE MONGODB
    |--------------------------------------------------------------------------
    |
    | Neo4j decide qué recomendar.
    | MongoDB entrega portada, autor, categoría y descripción.
    |
    */

    foreach ($recomendaciones as $recomendacion) {

        $libroIdTexto = trim(
            (string) (
                $recomendacion["libro_id"]
                ?? ""
            )
        );

        if ($libroIdTexto === "") {
            continue;
        }

        try {

            $libroId = new MongoDB\BSON\ObjectId(
                $libroIdTexto
            );

        } catch (Throwable $e) {
            continue;
        }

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
            continue;
        }

        $libro = $resultadoLibro[0];

        $librosRecomendados[] = [
            "id" => $libroIdTexto,

            "codigo" => trim(
                (string) (
                    $libro->codigo
                    ?? $recomendacion["codigo"]
                    ?? ""
                )
            ),

            "isbn" => trim(
                (string) (
                    $libro->isbn
                    ?? $recomendacion["isbn"]
                    ?? ""
                )
            ),

            "titulo" => trim(
                (string) (
                    $libro->titulo
                    ?? $recomendacion["titulo"]
                    ?? "Sin título"
                )
            ),

            "subtitulo" => trim(
                (string) (
                    $libro->subtitulo
                    ?? ""
                )
            ),

            "autor" => trim(
                (string) (
                    $libro->autor
                    ?? "Autor desconocido"
                )
            ),

            "categoria" => trim(
                (string) (
                    $libro->categoria
                    ?? "Sin categoría"
                )
            ),

            "editorial" => trim(
                (string) (
                    $libro->editorial
                    ?? ""
                )
            ),

            "anio" => $libro->anio_publicacion
                ?? "",

            "descripcion" => trim(
                (string) (
                    $libro->descripcion
                    ?? ""
                )
            ),

            "imagen" => trim(
                (string) (
                    $libro->imagen
                    ?? ""
                )
            ),

            "estado" => trim(
                (string) (
                    $libro->estado
                    ?? $recomendacion["estado"]
                    ?? "No disponible"
                )
            ),

            "puntaje" => (int) (
                $recomendacion["puntaje"]
                ?? 0
            ),

            "origenes" => $recomendacion["origenes"]
                ?? [],

            "motivos" => $recomendacion["motivos"]
                ?? []
        ];
    }

} catch (Throwable $e) {

    $error = "No fue posible cargar tus recomendaciones.";

    error_log(
        "Error en recomendaciones.php: " .
        $e->getMessage()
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

    <title>Recomendaciones | Biblioteca Inteligente</title>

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

        .hero-recomendaciones {
            background:
                linear-gradient(
                    135deg,
                    rgba(76, 29, 149, .96),
                    rgba(37, 99, 235, .92)
                );
            color: white;
            padding: 55px 0;
        }

        .hero-badge {
            display: inline-block;
            background: rgba(255, 255, 255, .16);
            border: 1px solid rgba(255, 255, 255, .26);
            border-radius: 999px;
            padding: 7px 13px;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .info-inteligencia {
            background: white;
            border-radius: 18px;
            padding: 22px;
            margin-top: -28px;
            position: relative;
            z-index: 5;
            box-shadow: 0 14px 32px rgba(0, 0, 0, .11);
        }

        .card-recomendacion {
            border: none;
            border-radius: 18px;
            overflow: hidden;
            height: 100%;
            transition: transform .2s, box-shadow .2s;
        }

        .card-recomendacion:hover {
            transform: translateY(-6px);
            box-shadow: 0 16px 32px rgba(0, 0, 0, .14);
        }

        .portada,
        .portada-vacia {
            width: 100%;
            height: 340px;
        }

        .portada {
            object-fit: cover;
            background: #e5e7eb;
        }

        .portada-vacia {
            background: linear-gradient(
                135deg,
                #e5e7eb,
                #cbd5e1
            );
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 72px;
        }

        .titulo-libro {
            min-height: 48px;
            font-weight: 700;
        }

        .descripcion {
            font-size: 14px;
            color: #6b7280;
            min-height: 64px;
        }

        .codigo {
            display: inline-block;
            font-family: monospace;
            background: #eef2ff;
            color: #3730a3;
            border-radius: 7px;
            padding: 4px 8px;
            font-size: 13px;
        }

        .estado {
            display: inline-block;
            border-radius: 999px;
            padding: 7px 11px;
            font-size: 13px;
            font-weight: 700;
        }

        .estado-disponible {
            background: #dcfce7;
            color: #166534;
        }

        .estado-prestado {
            background: #fef3c7;
            color: #92400e;
        }

        .estado-no-disponible {
            background: #fee2e2;
            color: #991b1b;
        }

        .motivo-box {
            background: #f5f3ff;
            border-left: 4px solid #7c3aed;
            border-radius: 10px;
            padding: 12px;
            font-size: 14px;
        }

        .origen {
            display: inline-block;
            background: #ede9fe;
            color: #5b21b6;
            border-radius: 999px;
            padding: 5px 9px;
            font-size: 12px;
            font-weight: 600;
            margin-right: 5px;
            margin-bottom: 5px;
        }

        .puntaje {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #111827;
            color: white;
            font-weight: 700;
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
                        class="nav-link"
                        href="mis_favoritos.php"
                    >
                        Favoritos
                    </a>

                </li>

                <li class="nav-item">

                    <a
                        class="nav-link active"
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

<section class="hero-recomendaciones">

    <div class="container">

        <span class="hero-badge">
            🤖 Recomendaciones generadas con Neo4j
        </span>

        <h1 class="fw-bold mb-3">
            Libros seleccionados para ti
        </h1>

        <p class="fs-5 mb-0 opacity-75">
            Analizamos tus lecturas, favoritos, calificaciones
            y usuarios con intereses similares.
        </p>

    </div>

</section>

<div class="container">

    <div class="info-inteligencia">

        <div class="row g-3 align-items-center">

            <div class="col-md-8">

                <h5 class="fw-bold mb-1">
                    ¿Cómo funciona?
                </h5>

                <p class="text-muted mb-0">
                    Neo4j relaciona usuarios, libros, autores y categorías.
                    Mientras más interactúes con la biblioteca,
                    mejores serán las recomendaciones.
                </p>

            </div>

            <div class="col-md-4 text-md-end">

                <a
                    href="catalogo.php"
                    class="btn btn-primary"
                >
                    Explorar catálogo
                </a>

            </div>

        </div>

    </div>

</div>

<main class="container py-5">

    <?php if ($error !== "") { ?>

        <div class="alert alert-danger">
            <?= escapar($error) ?>
        </div>

    <?php } ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

        <div>

            <h2 class="fw-bold mb-1">
                Recomendaciones para ti
            </h2>

            <p class="text-muted mb-0">
                <?= count($librosRecomendados) ?>
                resultado<?= count($librosRecomendados) === 1 ? "" : "s" ?>
                encontrados.
            </p>

        </div>

        <a
            href="recomendaciones.php"
            class="btn btn-outline-primary"
        >
            Actualizar recomendaciones
        </a>

    </div>

    <div class="row g-4">

        <?php if (empty($librosRecomendados)) { ?>

            <div class="col-12">

                <div class="alert alert-info text-center py-5">

                    <h5 class="fw-bold">
                        Todavía no tenemos suficientes recomendaciones.
                    </h5>

                    <p class="mb-3">
                        Marca libros como favoritos, solicita préstamos
                        o publica reseñas para que el sistema aprenda
                        tus preferencias.
                    </p>

                    <a
                        href="catalogo.php"
                        class="btn btn-primary"
                    >
                        Explorar libros
                    </a>

                </div>

            </div>

        <?php } ?>

        <?php foreach ($librosRecomendados as $libro) { ?>

            <?php

            $id = $libro["id"];
            $titulo = $libro["titulo"];
            $subtitulo = $libro["subtitulo"];
            $autor = $libro["autor"];
            $codigo = $libro["codigo"];
            $isbn = $libro["isbn"];
            $categoria = $libro["categoria"];
            $editorial = $libro["editorial"];
            $anio = $libro["anio"];
            $descripcion = $libro["descripcion"];
            $imagen = $libro["imagen"];
            $estado = $libro["estado"];
            $puntaje = $libro["puntaje"];
            $origenes = $libro["origenes"];
            $motivos = $libro["motivos"];

            ?>

            <div class="col-sm-6 col-lg-4 col-xl-3">

                <div class="card card-recomendacion shadow-sm">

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

                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">

                            <h5 class="titulo-libro mb-0">
                                <?= escapar($titulo) ?>
                            </h5>

                            <span
                                class="puntaje"
                                title="Puntaje interno de recomendación"
                            >
                                <?= escapar($puntaje) ?>
                            </span>

                        </div>

                        <?php if ($subtitulo !== "") { ?>

                            <p class="small text-muted mb-2">
                                <?= escapar($subtitulo) ?>
                            </p>

                        <?php } ?>

                        <p class="mb-2">

                            <strong>Autor:</strong>

                            <?= escapar($autor) ?>

                        </p>

                        <?php if ($codigo !== "") { ?>

                            <p class="mb-2">

                                <span class="codigo">
                                    <?= escapar($codigo) ?>
                                </span>

                            </p>

                        <?php } ?>

                        <?php if ($isbn !== "") { ?>

                            <p class="small mb-1">

                                <strong>ISBN:</strong>

                                <?= escapar($isbn) ?>

                            </p>

                        <?php } ?>

                        <p class="small mb-1">

                            <strong>Categoría:</strong>

                            <?= escapar($categoria) ?>

                        </p>

                        <?php if ($editorial !== "") { ?>

                            <p class="small mb-1">

                                <strong>Editorial:</strong>

                                <?= escapar($editorial) ?>

                            </p>

                        <?php } ?>

                        <?php if (
                            $anio !== "" &&
                            $anio !== null
                        ) { ?>

                            <p class="small mb-2">

                                <strong>Año:</strong>

                                <?= escapar($anio) ?>

                            </p>

                        <?php } ?>

                        <?php if ($descripcion !== "") { ?>

                            <p class="descripcion">
                                <?= escapar(
                                    resumenRecomendacion(
                                        $descripcion
                                    )
                                ) ?>
                            </p>

                        <?php } ?>

                        <p>

                            <span
                                class="estado <?= escapar(
                                    claseEstadoRecomendacion($estado)
                                ) ?>"
                            >
                                <?= iconoEstadoRecomendacion($estado) ?>
                                <?= escapar($estado) ?>
                            </span>

                        </p>

                        <div class="motivo-box mb-3">

                            <strong>
                                ¿Por qué te lo recomendamos?
                            </strong>

                            <?php if (!empty($motivos)) { ?>

                                <p class="mb-1 mt-2">

                                    Porque has mostrado interés en:

                                    <strong>
                                        <?= escapar(
                                            implode(
                                                ", ",
                                                $motivos
                                            )
                                        ) ?>
                                    </strong>

                                </p>

                            <?php } else { ?>

                                <p class="mb-1 mt-2">
                                    Este libro coincide con tus interacciones
                                    recientes en la biblioteca.
                                </p>

                            <?php } ?>

                            <?php if (!empty($origenes)) { ?>

                                <div class="mt-2">

                                    <?php foreach ($origenes as $origen) { ?>

                                        <span class="origen">
                                            <?= escapar($origen) ?>
                                        </span>

                                    <?php } ?>

                                </div>

                            <?php } ?>

                        </div>

                        <div class="mt-auto d-flex flex-wrap gap-2">

                            <a
                                href="detalle_libro.php?id=<?= urlencode($id) ?>"
                                class="btn btn-outline-primary btn-sm"
                            >
                                Ver detalle
                            </a>

                            <?php if ($estado === "Disponible") { ?>

                                <a
                                    href="solicitar_prestamo.php?id=<?= urlencode($id) ?>"
                                    class="btn btn-primary btn-sm"
                                    onclick="return confirm('¿Deseas solicitar este libro?');"
                                >
                                    Solicitar
                                </a>

                            <?php } else { ?>

                                <button
                                    type="button"
                                    class="btn btn-secondary btn-sm"
                                    disabled
                                >
                                    No disponible
                                </button>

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
            Recomendaciones personalizadas con MongoDB y Neo4j
            · <?= date("Y") ?>
        </small>

    </div>

</footer>

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>

</body>

</html>