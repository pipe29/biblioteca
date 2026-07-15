<?php

session_start();

if (!isset($_SESSION["usuario"])) {
    header("Location: login.php");
    exit;
}

require "config/conexion_mongodb.php";

$usuarioSesion = $_SESSION["usuario"];

$usuarioId = $usuarioSesion["id"] ?? "";
$nombreUsuario = $usuarioSesion["nombre"] ?? "Usuario";
$rolUsuario = $usuarioSesion["rol"] ?? "Usuario";

$buscar = trim($_GET["buscar"] ?? "");
$categoriaSeleccionada = trim($_GET["categoria"] ?? "");
$estadoSeleccionado = trim($_GET["estado"] ?? "");

$libros = [];
$categorias = [];
$prestamosActivos = [];
$error = "";

function escapar($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

function normalizarTextoCatalogo($texto)
{
    $texto = mb_strtolower(
        trim((string) $texto),
        "UTF-8"
    );

    $texto = strtr($texto, [
        "á" => "a",
        "é" => "e",
        "í" => "i",
        "ó" => "o",
        "ú" => "u",
        "ü" => "u",
        "ñ" => "n"
    ]);

    $texto = preg_replace(
        '/[^\p{L}\p{N}\s]/u',
        "",
        $texto
    );

    $texto = preg_replace(
        '/\s+/',
        " ",
        $texto
    );

    return trim($texto);
}

function normalizarAutorCatalogo($texto)
{
    return str_replace(
        " ",
        "",
        normalizarTextoCatalogo($texto)
    );
}

function resumenDescripcion($texto, $limite = 140)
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

$filtro = [];

if ($buscar !== "") {

    $buscarNormalizado = normalizarTextoCatalogo($buscar);
    $buscarAutor = normalizarAutorCatalogo($buscar);
    $buscarIsbn = preg_replace('/[^0-9Xx]/', "", $buscar);

    $condicionesBusqueda = [
        [
            "titulo_normalizado" => [
                '$regex' => preg_quote($buscarNormalizado, "/"),
                '$options' => "i"
            ]
        ],
        [
            "subtitulo_normalizado" => [
                '$regex' => preg_quote($buscarNormalizado, "/"),
                '$options' => "i"
            ]
        ],
        [
            "autor_normalizado" => [
                '$regex' => preg_quote($buscarAutor, "/"),
                '$options' => "i"
            ]
        ],
        [
            "categoria_normalizada" => [
                '$regex' => preg_quote($buscarNormalizado, "/"),
                '$options' => "i"
            ]
        ],
        [
            "editorial_normalizada" => [
                '$regex' => preg_quote($buscarNormalizado, "/"),
                '$options' => "i"
            ]
        ],
        [
            "codigo" => [
                '$regex' => preg_quote($buscar, "/"),
                '$options' => "i"
            ]
        ]
    ];

    if ($buscarIsbn !== "") {
        $condicionesBusqueda[] = [
            "isbn" => [
                '$regex' => preg_quote($buscarIsbn, "/"),
                '$options' => "i"
            ]
        ];
    }

    $filtro['$or'] = $condicionesBusqueda;
}

if ($categoriaSeleccionada !== "") {
    $filtro["categoria_normalizada"] =
        normalizarTextoCatalogo($categoriaSeleccionada);
}

if ($estadoSeleccionado !== "") {
    $filtro["estado"] = $estadoSeleccionado;
}

try {

    $libros = mongo_find(
        "libros",
        $filtro,
        [
            "sort" => [
                "fecha_creacion" => -1
            ]
        ]
    );

    $todosLosLibros = mongo_find("libros");

    $categoriasUnicas = [];

    foreach ($todosLosLibros as $libroCategoria) {

        $nombreCategoria = trim(
            (string) ($libroCategoria->categoria ?? "")
        );

        if ($nombreCategoria === "") {
            continue;
        }

        $categoriaNormalizada = isset(
            $libroCategoria->categoria_normalizada
        )
            ? trim(
                (string) $libroCategoria->categoria_normalizada
            )
            : normalizarTextoCatalogo($nombreCategoria);

        $categoriasUnicas[$categoriaNormalizada] =
            $nombreCategoria;
    }

    $categorias = array_values($categoriasUnicas);

    sort(
        $categorias,
        SORT_NATURAL | SORT_FLAG_CASE
    );

    if ($usuarioId !== "") {

        $prestamosUsuario = mongo_find(
            "prestamos",
            [
                "usuario_id" => $usuarioId,
                "estado" => [
                    '$in' => [
                        "Solicitado",
                        "Aprobado",
                        "Prestado",
                        "Atrasado"
                    ]
                ]
            ]
        );

        foreach ($prestamosUsuario as $prestamo) {

            $libroPrestamoId = trim(
                (string) ($prestamo->libro_id ?? "")
            );

            if ($libroPrestamoId !== "") {
                $prestamosActivos[$libroPrestamoId] =
                    $prestamo->estado ?? "Solicitado";
            }
        }
    }

} catch (Throwable $e) {

    $error = "No fue posible cargar el catálogo.";

    error_log(
        "Error en catalogo.php: " .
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

    <title>Catálogo | Biblioteca Inteligente</title>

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

        .hero-catalogo {
            background: linear-gradient(
                135deg,
                #1d4ed8,
                #4f46e5
            );
            color: white;
            padding: 45px 0;
        }

        .buscador-contenedor {
            background: white;
            border-radius: 18px;
            padding: 22px;
            margin-top: -35px;
            box-shadow: 0 14px 35px rgba(0, 0, 0, .13);
            position: relative;
            z-index: 10;
        }

        .card-libro {
            border: none;
            border-radius: 18px;
            overflow: hidden;
            height: 100%;
            transition: transform .2s, box-shadow .2s;
        }

        .card-libro:hover {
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
            font-weight: 700;
            min-height: 48px;
        }

        .autor-libro {
            min-height: 24px;
        }

        .descripcion-libro {
            font-size: 14px;
            min-height: 64px;
        }

        .codigo-libro {
            font-family: monospace;
            font-size: 13px;
            background: #eef2ff;
            color: #3730a3;
            padding: 4px 7px;
            border-radius: 6px;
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

        .badge-estado {
            display: inline-block;
            padding: 7px 10px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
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
                        class="nav-link active"
                        href="catalogo.php"
                    >
                        Catálogo
                    </a>
                </li>

                <?php if ($rolUsuario === "Administrador") { ?>

                    <li class="nav-item">
                        <a
                            class="nav-link"
                            href="dashboard.php"
                        >
                            Panel administrador
                        </a>
                    </li>

                <?php } else { ?>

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
                            href="recomendaciones.php"
                        >
                            Recomendaciones
                        </a>
                    </li>

                <?php } ?>

                <li class="nav-item ms-lg-3">

                    <span class="navbar-text me-3">
                        Hola,
                        <?= escapar($nombreUsuario) ?>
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

<section class="hero-catalogo">

    <div class="container">

        <h1 class="fw-bold">
            Encuentra tu próxima lectura
        </h1>

        <p class="mb-0 fs-5 opacity-75">
            Explora libros por título, autor, categoría, ISBN o código.
        </p>

    </div>

</section>

<div class="container">

    <form
        method="GET"
        action="catalogo.php"
        class="buscador-contenedor"
    >

        <div class="row g-3">

            <div class="col-lg-6">

                <label
                    for="buscar"
                    class="form-label fw-semibold"
                >
                    Buscar
                </label>

                <input
                    type="text"
                    id="buscar"
                    name="buscar"
                    class="form-control"
                    placeholder="Título, autor, categoría, ISBN o código"
                    value="<?= escapar($buscar) ?>"
                >

            </div>

            <div class="col-lg-3">

                <label
                    for="categoria"
                    class="form-label fw-semibold"
                >
                    Categoría
                </label>

                <select
                    id="categoria"
                    name="categoria"
                    class="form-select"
                >

                    <option value="">
                        Todas las categorías
                    </option>

                    <?php foreach ($categorias as $categoria) { ?>

                        <option
                            value="<?= escapar($categoria) ?>"
                            <?= $categoriaSeleccionada === $categoria
                                ? "selected"
                                : "" ?>
                        >
                            <?= escapar($categoria) ?>
                        </option>

                    <?php } ?>

                </select>

            </div>

            <div class="col-lg-2">

                <label
                    for="estado"
                    class="form-label fw-semibold"
                >
                    Estado
                </label>

                <select
                    id="estado"
                    name="estado"
                    class="form-select"
                >

                    <option value="">
                        Todos
                    </option>

                    <option
                        value="Disponible"
                        <?= $estadoSeleccionado === "Disponible"
                            ? "selected"
                            : "" ?>
                    >
                        Disponible
                    </option>

                    <option
                        value="Prestado"
                        <?= $estadoSeleccionado === "Prestado"
                            ? "selected"
                            : "" ?>
                    >
                        Prestado
                    </option>

                    <option
                        value="No disponible"
                        <?= $estadoSeleccionado === "No disponible"
                            ? "selected"
                            : "" ?>
                    >
                        No disponible
                    </option>

                </select>

            </div>

            <div class="col-lg-1 d-flex align-items-end">

                <button
                    type="submit"
                    class="btn btn-primary w-100"
                >
                    🔎
                </button>

            </div>

        </div>

        <?php if (
            $buscar !== "" ||
            $categoriaSeleccionada !== "" ||
            $estadoSeleccionado !== ""
        ) { ?>

            <div class="mt-3">

                <a
                    href="catalogo.php"
                    class="btn btn-outline-secondary btn-sm"
                >
                    Limpiar filtros
                </a>

            </div>

        <?php } ?>

    </form>

</div>

<main class="container py-5">

    <?php if (isset($_GET["mensaje"])) { ?>

        <?php if ($_GET["mensaje"] === "solicitado") { ?>

            <div class="alert alert-success">
                Solicitud de préstamo enviada correctamente.
            </div>

        <?php } ?>

        <?php if ($_GET["mensaje"] === "duplicado") { ?>

            <div class="alert alert-warning">
                Ya tienes una solicitud o préstamo activo para este libro.
            </div>

        <?php } ?>

        <?php if ($_GET["mensaje"] === "no_disponible") { ?>

            <div class="alert alert-warning">
                El libro ya no se encuentra disponible.
            </div>

        <?php } ?>

    <?php } ?>

    <?php if ($error !== "") { ?>

        <div class="alert alert-danger">
            <?= escapar($error) ?>
        </div>

    <?php } ?>

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h2 class="fw-bold mb-0">
            Catálogo
        </h2>

        <span class="text-muted">
            <?= count($libros) ?>
            libro<?= count($libros) === 1 ? "" : "s" ?>
        </span>

    </div>

    <div class="row g-4">

        <?php if (empty($libros)) { ?>

            <div class="col-12">

                <div class="alert alert-info text-center py-4">
                    No se encontraron libros con los filtros seleccionados.
                </div>

            </div>

        <?php } ?>

        <?php foreach ($libros as $libro) { ?>

            <?php

            $id = isset($libro->_id)
                ? (string) $libro->_id
                : "";

            $codigo = trim(
                (string) ($libro->codigo ?? "Sin código")
            );

            $isbn = trim(
                (string) ($libro->isbn ?? "")
            );

            $titulo = trim(
                (string) ($libro->titulo ?? "Sin título")
            );

            $subtitulo = trim(
                (string) ($libro->subtitulo ?? "")
            );

            $autor = trim(
                (string) ($libro->autor ?? "Autor desconocido")
            );

            $categoria = trim(
                (string) ($libro->categoria ?? "Sin categoría")
            );

            $editorial = trim(
                (string) ($libro->editorial ?? "")
            );

            $anio = $libro->anio_publicacion ?? "";

            $descripcion = trim(
                (string) ($libro->descripcion ?? "")
            );

            $estado = trim(
                (string) ($libro->estado ?? "No disponible")
            );

            $imagen = trim(
                (string) ($libro->imagen ?? "")
            );

            $tienePrestamoActivo = isset(
                $prestamosActivos[$id]
            );

            $estadoPrestamoUsuario = $tienePrestamoActivo
                ? $prestamosActivos[$id]
                : "";

            ?>

            <div class="col-sm-6 col-lg-4 col-xl-3">

                <div class="card card-libro shadow-sm">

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

                        <h5 class="titulo-libro">
                            <?= escapar($titulo) ?>
                        </h5>

                        <?php if ($subtitulo !== "") { ?>

                            <p class="small text-muted mb-2">
                                <?= escapar($subtitulo) ?>
                            </p>

                        <?php } ?>

                        <p class="autor-libro mb-2">
                            <strong>Autor:</strong>
                            <?= escapar($autor) ?>
                        </p>

                        <p class="mb-2">
                            <span class="codigo-libro">
                                <?= escapar($codigo) ?>
                            </span>
                        </p>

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

                        <?php if ($anio !== "" && $anio !== null) { ?>

                            <p class="small mb-2">
                                <strong>Año:</strong>
                                <?= escapar($anio) ?>
                            </p>

                        <?php } ?>

                        <?php if ($descripcion !== "") { ?>

                            <p class="descripcion-libro text-muted">
                                <?= escapar(
                                    resumenDescripcion(
                                        $descripcion
                                    )
                                ) ?>
                            </p>

                        <?php } ?>

                        <p>

                            <?php if ($estado === "Disponible") { ?>

                                <span class="badge-estado estado-disponible">
                                    🟢 Disponible
                                </span>

                            <?php } ?>

                            <?php if ($estado === "Prestado") { ?>

                                <span class="badge-estado estado-prestado">
                                    🟡 Prestado
                                </span>

                            <?php } ?>

                            <?php if (
                                $estado !== "Disponible" &&
                                $estado !== "Prestado"
                            ) { ?>

                                <span class="badge-estado estado-no-disponible">
                                    🔴 <?= escapar($estado) ?>
                                </span>

                            <?php } ?>

                        </p>

                        <div class="mt-auto">

                            <a
                                href="detalle_libro.php?id=<?= urlencode($id) ?>"
                                class="btn btn-outline-primary btn-sm"
                            >
                                Ver detalle
                            </a>

                            <?php if ($rolUsuario === "Administrador") { ?>

                                <a
                                    href="editar_libro.php?id=<?= urlencode($id) ?>"
                                    class="btn btn-warning btn-sm"
                                >
                                    Editar
                                </a>

                            <?php } ?>

                            <?php if (
                                $rolUsuario !== "Administrador" &&
                                $tienePrestamoActivo
                            ) { ?>

                                <button
                                    type="button"
                                    class="btn btn-secondary btn-sm"
                                    disabled
                                >
                                    <?= escapar($estadoPrestamoUsuario) ?>
                                </button>

                            <?php } ?>

                            <?php if (
                                $rolUsuario !== "Administrador" &&
                                !$tienePrestamoActivo &&
                                $estado === "Disponible"
                            ) { ?>

                                <a
                                    href="solicitar_prestamo.php?id=<?= urlencode($id) ?>"
                                    class="btn btn-primary btn-sm"
                                    onclick="return confirm('¿Deseas solicitar este libro?');"
                                >
                                    Solicitar
                                </a>

                            <?php } ?>

                            <?php if (
                                $rolUsuario !== "Administrador" &&
                                !$tienePrestamoActivo &&
                                $estado !== "Disponible"
                            ) { ?>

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
            MongoDB + Neo4j · <?= date("Y") ?>
        </small>

    </div>

</footer>

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>

</body>

</html>