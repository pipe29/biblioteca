<?php

error_reporting(E_ALL);
ini_set("display_errors", "1");

session_start();

if (!isset($_SESSION["usuario"])) {
    header("Location: login.php");
    exit;
}

require "config/conexion_mongodb.php";

$usuarioSesion = $_SESSION["usuario"];

$usuarioId = trim(
    (string) ($usuarioSesion["id"] ?? "")
);

$nombreUsuario = trim(
    (string) ($usuarioSesion["nombre"] ?? "Usuario")
);

$rolUsuario = trim(
    (string) ($usuarioSesion["rol"] ?? "Usuario")
);

$idLibroTexto = trim($_GET["id"] ?? "");

if ($idLibroTexto === "") {
    header("Location: catalogo.php");
    exit;
}

$libro = null;
$resenas = [];
$librosRelacionados = [];
$prestamoActivo = null;
$usuarioPuedeResenar = false;
$usuarioYaReseno = false;
$esFavorito = false;
$error = "";

$promedioCalificacion = 0;
$totalResenas = 0;

function escapar($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

function normalizarTextoDetalle($texto)
{
    $texto = mb_strtolower(
        trim((string) $texto),
        "UTF-8"
    );

    $texto = strtr(
        $texto,
        [
            "á" => "a",
            "é" => "e",
            "í" => "i",
            "ó" => "o",
            "ú" => "u",
            "ü" => "u",
            "ñ" => "n"
        ]
    );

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

function formatearFechaDetalle($fecha)
{
    if (!$fecha instanceof MongoDB\BSON\UTCDateTime) {
        return "";
    }

    return $fecha
        ->toDateTime()
        ->setTimezone(
            new DateTimeZone("America/Santiago")
        )
        ->format("d-m-Y H:i");
}

function claseEstadoDetalle($estado)
{
    if ($estado === "Disponible") {
        return "estado-disponible";
    }

    if ($estado === "Prestado") {
        return "estado-prestado";
    }

    return "estado-no-disponible";
}

function iconoEstadoDetalle($estado)
{
    if ($estado === "Disponible") {
        return "🟢";
    }

    if ($estado === "Prestado") {
        return "🟡";
    }

    return "🔴";
}

function estrellasVisuales($calificacion)
{
    $calificacion = (int) $calificacion;
    $resultado = "";

    for ($i = 1; $i <= 5; $i++) {
        $resultado .= $i <= $calificacion
            ? "★"
            : "☆";
    }

    return $resultado;
}

try {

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

    /*
    |--------------------------------------------------------------------------
    | CARGAR RESEÑAS DEL LIBRO
    |--------------------------------------------------------------------------
    */

    $resenas = mongo_find(
        "resenas",
        [
            "libro_id" => $idLibroTexto
        ],
        [
            "sort" => [
                "fecha_creacion" => -1
            ]
        ]
    );

    $totalResenas = count($resenas);

    if ($totalResenas > 0) {

        $sumaCalificaciones = 0;

        foreach ($resenas as $resena) {

            $sumaCalificaciones += (int) (
                $resena->calificacion ?? 0
            );

            if (
                $usuarioId !== "" &&
                trim(
                    (string) ($resena->usuario_id ?? "")
                ) === $usuarioId
            ) {
                $usuarioYaReseno = true;
            }
        }

        $promedioCalificacion = round(
            $sumaCalificaciones / $totalResenas,
            1
        );
    }

    /*
    |--------------------------------------------------------------------------
    | REVISAR PRÉSTAMO ACTIVO DEL USUARIO
    |--------------------------------------------------------------------------
    */

    if (
        $usuarioId !== "" &&
        $rolUsuario !== "Administrador"
    ) {

        $prestamosActivos = mongo_find(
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

        if (!empty($prestamosActivos)) {
            $prestamoActivo = $prestamosActivos[0];
        }

        /*
        |--------------------------------------------------------------------------
        | PERMITIR RESEÑA SOLO SI YA DEVOLVIÓ EL LIBRO
        |--------------------------------------------------------------------------
        */

        $prestamosDevueltos = mongo_find(
            "prestamos",
            [
                "usuario_id" => $usuarioId,
                "libro_id" => $idLibroTexto,
                "estado" => "Devuelto"
            ],
            [
                "limit" => 1
            ]
        );

        $usuarioPuedeResenar =
            !empty($prestamosDevueltos) &&
            !$usuarioYaReseno;

        /*
        |--------------------------------------------------------------------------
        | REVISAR FAVORITO
        |--------------------------------------------------------------------------
        */

        $favoritos = mongo_find(
            "favoritos",
            [
                "usuario_id" => $usuarioId,
                "libro_id" => $idLibroTexto
            ],
            [
                "limit" => 1
            ]
        );

        $esFavorito = !empty($favoritos);
    }

    /*
    |--------------------------------------------------------------------------
    | LIBROS RELACIONADOS POR CATEGORÍA
    |--------------------------------------------------------------------------
    */

    $categoriaNormalizada = trim(
        (string) (
            $libro->categoria_normalizada
            ?? normalizarTextoDetalle(
                $libro->categoria ?? ""
            )
        )
    );

    if ($categoriaNormalizada !== "") {

        $librosRelacionados = mongo_find(
            "libros",
            [
                "_id" => [
                    '$ne' => $libroId
                ],
                "categoria_normalizada" =>
                    $categoriaNormalizada
            ],
            [
                "sort" => [
                    "fecha_creacion" => -1
                ],
                "limit" => 4
            ]
        );
    }

} catch (Throwable $e) {

    error_log(
        "Error en detalle_libro.php: " .
        $e->getMessage()
    );

    $error = "No fue posible cargar el libro.";
}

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

$editorial = trim(
    (string) ($libro->editorial ?? "")
);

$anioPublicacion = $libro->anio_publicacion ?? "";

$paginas = $libro->paginas ?? "";

$edicion = trim(
    (string) ($libro->edicion ?? "")
);

$categoria = trim(
    (string) ($libro->categoria ?? "Sin categoría")
);

$descripcion = trim(
    (string) ($libro->descripcion ?? "")
);

$estado = trim(
    (string) ($libro->estado ?? "No disponible")
);

$imagen = trim(
    (string) ($libro->imagen ?? "")
);

?>
<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        <?= escapar($titulo) ?> | Biblioteca Inteligente
    </title>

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

        .detalle-header {
            background: linear-gradient(
                135deg,
                #1d4ed8,
                #4f46e5
            );
            color: white;
            padding: 42px 0;
        }

        .detalle-card {
            border: none;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 16px 38px rgba(0, 0, 0, .12);
        }

        .portada-principal {
            width: 100%;
            max-width: 360px;
            height: 500px;
            object-fit: cover;
            border-radius: 16px;
            box-shadow: 0 14px 28px rgba(0, 0, 0, .18);
            background: #e5e7eb;
        }

        .portada-principal-vacia {
            width: 100%;
            max-width: 360px;
            height: 500px;
            border-radius: 16px;
            background: linear-gradient(
                135deg,
                #e5e7eb,
                #cbd5e1
            );
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 90px;
        }

        .codigo-libro {
            display: inline-block;
            font-family: monospace;
            background: #eef2ff;
            color: #3730a3;
            padding: 6px 10px;
            border-radius: 8px;
        }

        .estado-libro {
            display: inline-block;
            padding: 9px 14px;
            border-radius: 999px;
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

        .dato-box {
            background: #f8fafc;
            border-radius: 12px;
            padding: 14px;
            height: 100%;
        }

        .dato-label {
            color: #64748b;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
        }

        .dato-valor {
            font-size: 16px;
            color: #111827;
            margin-top: 4px;
        }

        .rating-grande {
            color: #f59e0b;
            font-size: 26px;
            letter-spacing: 2px;
        }

        .descripcion {
            white-space: pre-line;
            line-height: 1.8;
            color: #374151;
        }

        .accion-card {
            background: #f8fafc;
            border-radius: 15px;
            padding: 20px;
        }

        .seccion-card {
            background: white;
            border-radius: 18px;
            padding: 28px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, .08);
        }

        .resena-card {
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 18px;
        }

        .estrellas-resena {
            color: #f59e0b;
            font-size: 21px;
            letter-spacing: 1px;
        }

        .relacionado-card {
            border: none;
            border-radius: 15px;
            overflow: hidden;
            height: 100%;
            transition: transform .2s, box-shadow .2s;
        }

        .relacionado-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 26px rgba(0, 0, 0, .13);
        }

        .relacionado-portada,
        .relacionado-vacio {
            width: 100%;
            height: 250px;
        }

        .relacionado-portada {
            object-fit: cover;
            background: #e5e7eb;
        }

        .relacionado-vacio {
            display: flex;
            justify-content: center;
            align-items: center;
            background: #e5e7eb;
            font-size: 58px;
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
            data-bs-target="#menuDetalle"
        >
            <span class="navbar-toggler-icon"></span>
        </button>

        <div
            class="collapse navbar-collapse"
            id="menuDetalle"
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

<section class="detalle-header">

    <div class="container">

        <a
            href="catalogo.php"
            class="btn btn-light btn-sm mb-3"
        >
            ← Volver al catálogo
        </a>

        <h1 class="fw-bold mb-1">
            <?= escapar($titulo) ?>
        </h1>

        <?php if ($subtitulo !== "") { ?>

            <p class="fs-5 mb-0 opacity-75">
                <?= escapar($subtitulo) ?>
            </p>

        <?php } ?>

    </div>

</section>

<main class="container py-5">

    <?php if ($error !== "") { ?>

        <div class="alert alert-danger">
            <?= escapar($error) ?>
        </div>

    <?php } ?>

    <?php if (isset($_GET["mensaje"])) { ?>

        <?php if ($_GET["mensaje"] === "solicitado") { ?>

            <div class="alert alert-success">
                Solicitud de préstamo enviada correctamente.
            </div>

        <?php } ?>

        <?php if ($_GET["mensaje"] === "resena_creada") { ?>

            <div class="alert alert-success">
                Tu reseña fue publicada correctamente.
            </div>

        <?php } ?>

        <?php if ($_GET["mensaje"] === "favorito_agregado") { ?>

            <div class="alert alert-success">
                Libro agregado a favoritos.
            </div>

        <?php } ?>

        <?php if ($_GET["mensaje"] === "favorito_eliminado") { ?>

            <div class="alert alert-info">
                Libro eliminado de favoritos.
            </div>

        <?php } ?>

    <?php } ?>

    <div class="card detalle-card">

        <div class="card-body p-4 p-lg-5">

            <div class="row g-5">

                <div class="col-lg-4 text-center">

                    <?php if ($imagen !== "") { ?>

                        <img
                            src="<?= escapar($imagen) ?>"
                            class="portada-principal"
                            alt="Portada de <?= escapar($titulo) ?>"
                            onerror="
                                this.style.display='none';
                                this.nextElementSibling.style.display='flex';
                            "
                        >

                        <div
                            class="portada-principal-vacia"
                            style="display:none;"
                        >
                            📚
                        </div>

                    <?php } else { ?>

                        <div class="portada-principal-vacia mx-auto">
                            📚
                        </div>

                    <?php } ?>

                </div>

                <div class="col-lg-8">

                    <div class="d-flex flex-wrap justify-content-between gap-3 mb-3">

                        <div>

                            <span class="codigo-libro">
                                <?= escapar($codigo) ?>
                            </span>

                        </div>

                        <div>

                            <span
                                class="estado-libro <?= escapar(
                                    claseEstadoDetalle($estado)
                                ) ?>"
                            >
                                <?= iconoEstadoDetalle($estado) ?>
                                <?= escapar($estado) ?>
                            </span>

                        </div>

                    </div>

                    <h2 class="fw-bold mb-2">
                        <?= escapar($titulo) ?>
                    </h2>

                    <?php if ($subtitulo !== "") { ?>

                        <p class="text-muted fs-5">
                            <?= escapar($subtitulo) ?>
                        </p>

                    <?php } ?>

                    <p class="fs-5">
                        por
                        <strong>
                            <?= escapar($autor) ?>
                        </strong>
                    </p>

                    <div class="d-flex flex-wrap align-items-center gap-3 mb-4">

                        <div class="rating-grande">

                            <?php if ($totalResenas > 0) { ?>

                                <?= estrellasVisuales(
                                    (int) round($promedioCalificacion)
                                ) ?>

                            <?php } else { ?>

                                ☆☆☆☆☆

                            <?php } ?>

                        </div>

                        <div>

                            <?php if ($totalResenas > 0) { ?>

                                <strong>
                                    <?= escapar($promedioCalificacion) ?>
                                </strong>

                                de 5 ·

                                <?= $totalResenas ?>

                                reseña<?= $totalResenas === 1
                                    ? ""
                                    : "s" ?>

                            <?php } else { ?>

                                <span class="text-muted">
                                    Aún no hay reseñas.
                                </span>

                            <?php } ?>

                        </div>

                    </div>

                    <div class="row g-3 mb-4">

                        <?php if ($isbn !== "") { ?>

                            <div class="col-sm-6">

                                <div class="dato-box">

                                    <div class="dato-label">
                                        ISBN
                                    </div>

                                    <div class="dato-valor">
                                        <?= escapar($isbn) ?>
                                    </div>

                                </div>

                            </div>

                        <?php } ?>

                        <div class="col-sm-6">

                            <div class="dato-box">

                                <div class="dato-label">
                                    Categoría
                                </div>

                                <div class="dato-valor">
                                    <?= escapar($categoria) ?>
                                </div>

                            </div>

                        </div>

                        <?php if ($editorial !== "") { ?>

                            <div class="col-sm-6">

                                <div class="dato-box">

                                    <div class="dato-label">
                                        Editorial
                                    </div>

                                    <div class="dato-valor">
                                        <?= escapar($editorial) ?>
                                    </div>

                                </div>

                            </div>

                        <?php } ?>

                        <?php if (
                            $anioPublicacion !== "" &&
                            $anioPublicacion !== null
                        ) { ?>

                            <div class="col-sm-6">

                                <div class="dato-box">

                                    <div class="dato-label">
                                        Año de publicación
                                    </div>

                                    <div class="dato-valor">
                                        <?= escapar($anioPublicacion) ?>
                                    </div>

                                </div>

                            </div>

                        <?php } ?>

                        <?php if (
                            $paginas !== "" &&
                            $paginas !== null
                        ) { ?>

                            <div class="col-sm-6">

                                <div class="dato-box">

                                    <div class="dato-label">
                                        Páginas
                                    </div>

                                    <div class="dato-valor">
                                        <?= escapar($paginas) ?>
                                    </div>

                                </div>

                            </div>

                        <?php } ?>

                        <?php if ($edicion !== "") { ?>

                            <div class="col-sm-6">

                                <div class="dato-box">

                                    <div class="dato-label">
                                        Edición
                                    </div>

                                    <div class="dato-valor">
                                        <?= escapar($edicion) ?>
                                    </div>

                                </div>

                            </div>

                        <?php } ?>

                    </div>

                    <?php if ($descripcion !== "") { ?>

                        <h4 class="fw-bold">
                            Descripción
                        </h4>

                        <p class="descripcion">
                            <?= escapar($descripcion) ?>
                        </p>

                    <?php } else { ?>

                        <div class="alert alert-light border">
                            Este libro todavía no tiene una descripción.
                        </div>

                    <?php } ?>
                    <div class="accion-card mt-4">

<div class="d-flex flex-wrap gap-2">

    <?php if ($rolUsuario === "Administrador") { ?>

        <a
            href="editar_libro.php?id=<?= urlencode($idLibroTexto) ?>"
            class="btn btn-warning"
        >
            Editar libro
        </a>

        <a
            href="libros.php"
            class="btn btn-outline-secondary"
        >
            Volver a administración
        </a>

    <?php } ?>

    <?php if ($rolUsuario !== "Administrador") { ?>

        <?php if ($prestamoActivo !== null) { ?>

            <button
                type="button"
                class="btn btn-secondary"
                disabled
            >
                Préstamo:
                <?= escapar(
                    $prestamoActivo->estado
                    ?? "Solicitado"
                ) ?>
            </button>

        <?php } ?>

        <?php if (
            $prestamoActivo === null &&
            $estado === "Disponible"
        ) { ?>

            <a
                href="solicitar_prestamo.php?id=<?= urlencode($idLibroTexto) ?>"
                class="btn btn-primary"
                onclick="return confirm('¿Deseas solicitar este libro?');"
            >
                Solicitar préstamo
            </a>

        <?php } ?>

        <?php if (
            $prestamoActivo === null &&
            $estado !== "Disponible"
        ) { ?>

            <button
                type="button"
                class="btn btn-secondary"
                disabled
            >
                Libro no disponible
            </button>

        <?php } ?>

        <?php if ($esFavorito) { ?>

            <a
                href="eliminar_favorito.php?id=<?= urlencode($idLibroTexto) ?>"
                class="btn btn-outline-danger"
            >
                Quitar de favoritos
            </a>

        <?php } else { ?>

            <a
                href="agregar_favorito.php?id=<?= urlencode($idLibroTexto) ?>"
                class="btn btn-outline-danger"
            >
                ❤️ Agregar a favoritos
            </a>

        <?php } ?>

    <?php } ?>

</div>

</div>

</div>

</div>

</div>

</div>

<section
id="resenas"
class="seccion-card mt-5"
>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

<div>

<h3 class="fw-bold mb-1">
⭐ Reseñas
</h3>

<p class="text-muted mb-0">
Opiniones de lectores que ya devolvieron este libro.
</p>

</div>

<span class="badge bg-dark fs-6">
<?= $totalResenas ?>
reseña<?= $totalResenas === 1 ? "" : "s" ?>
</span>

</div>

<?php if (
$rolUsuario !== "Administrador" &&
$usuarioPuedeResenar
) { ?>

<div class="border rounded-4 p-4 mb-4">

<h5 class="fw-bold mb-3">
Escribe tu reseña
</h5>

<form
action="guardar_resena.php"
method="POST"
>

<input
type="hidden"
name="libro_id"
value="<?= escapar($idLibroTexto) ?>"
>

<div class="mb-3">

<label
    for="calificacion"
    class="form-label fw-semibold"
>
    Calificación
</label>

<select
    id="calificacion"
    name="calificacion"
    class="form-select"
    required
>

    <option value="">
        Selecciona una calificación
    </option>

    <option value="5">
        ★★★★★ Excelente
    </option>

    <option value="4">
        ★★★★☆ Muy bueno
    </option>

    <option value="3">
        ★★★☆☆ Bueno
    </option>

    <option value="2">
        ★★☆☆☆ Regular
    </option>

    <option value="1">
        ★☆☆☆☆ Malo
    </option>

</select>

</div>

<div class="mb-3">

<label
    for="comentario"
    class="form-label fw-semibold"
>
    Comentario
</label>

<textarea
    id="comentario"
    name="comentario"
    class="form-control"
    rows="5"
    maxlength="1500"
    placeholder="Comparte tu opinión sobre este libro..."
    required
></textarea>

<div class="form-text">
    Máximo 1500 caracteres.
</div>

</div>

<button
type="submit"
class="btn btn-warning"
>
Publicar reseña
</button>

</form>

</div>

<?php } ?>

<?php if (
$rolUsuario !== "Administrador" &&
$usuarioYaReseno
) { ?>

<div class="alert alert-info">
Ya publicaste una reseña para este libro.
</div>

<?php } ?>

<?php if (
$rolUsuario !== "Administrador" &&
!$usuarioPuedeResenar &&
!$usuarioYaReseno
) { ?>

<div class="alert alert-light border">
Podrás escribir una reseña después de devolver el libro.
</div>

<?php } ?>

<?php if (empty($resenas)) { ?>

<div class="alert alert-info text-center">
Este libro todavía no tiene reseñas.
</div>

<?php } ?>

<div class="d-grid gap-3">

<?php foreach ($resenas as $resena) { ?>

<?php

$resenaNombre = trim(
(string) (
$resena->usuario_nombre
?? "Usuario"
)
);

$resenaCalificacion = (int) (
$resena->calificacion
?? 0
);

$resenaComentario = trim(
(string) (
$resena->comentario
?? ""
)
);

$resenaFecha = formatearFechaDetalle(
$resena->fecha_creacion
?? null
);

?>

<article class="resena-card">

<div class="d-flex flex-wrap justify-content-between gap-2">

<div>

    <strong>
        <?= escapar($resenaNombre) ?>
    </strong>

    <div class="estrellas-resena">
        <?= estrellasVisuales(
            $resenaCalificacion
        ) ?>
    </div>

</div>

<?php if ($resenaFecha !== "") { ?>

    <small class="text-muted">
        <?= escapar($resenaFecha) ?>
    </small>

<?php } ?>

</div>

<?php if ($resenaComentario !== "") { ?>

<p class="mb-0 mt-3">
    <?= nl2br(
        escapar($resenaComentario)
    ) ?>
</p>

<?php } ?>

</article>

<?php } ?>

</div>

</section>

<?php if (!empty($librosRelacionados)) { ?>

<section class="seccion-card mt-5">

<div class="mb-4">

<h3 class="fw-bold mb-1">
📚 Libros relacionados
</h3>

<p class="text-muted mb-0">
Otros libros de la categoría
<?= escapar($categoria) ?>.
</p>

</div>

<div class="row g-4">

<?php foreach ($librosRelacionados as $relacionado) { ?>

<?php

$relacionadoId = isset($relacionado->_id)
? (string) $relacionado->_id
: "";

$relacionadoTitulo = trim(
(string) (
    $relacionado->titulo
    ?? "Sin título"
)
);

$relacionadoAutor = trim(
(string) (
    $relacionado->autor
    ?? "Autor desconocido"
)
);

$relacionadoImagen = trim(
(string) (
    $relacionado->imagen
    ?? ""
)
);

$relacionadoEstado = trim(
(string) (
    $relacionado->estado
    ?? "No disponible"
)
);

?>

<div class="col-sm-6 col-lg-3">

<div class="card relacionado-card shadow-sm">

    <?php if ($relacionadoImagen !== "") { ?>

        <img
            src="<?= escapar($relacionadoImagen) ?>"
            class="card-img-top relacionado-portada"
            alt="Portada de <?= escapar($relacionadoTitulo) ?>"
            loading="lazy"
            onerror="
                this.style.display='none';
                this.nextElementSibling.style.display='flex';
            "
        >

        <div
            class="relacionado-vacio"
            style="display:none;"
        >
            📚
        </div>

    <?php } else { ?>

        <div class="relacionado-vacio">
            📚
        </div>

    <?php } ?>

    <div class="card-body d-flex flex-column">

        <h6 class="fw-bold">
            <?= escapar($relacionadoTitulo) ?>
        </h6>

        <p class="small text-muted">
            <?= escapar($relacionadoAutor) ?>
        </p>

        <p class="small">
            <?= iconoEstadoDetalle(
                $relacionadoEstado
            ) ?>
            <?= escapar($relacionadoEstado) ?>
        </p>

        <a
            href="detalle_libro.php?id=<?= urlencode($relacionadoId) ?>"
            class="btn btn-outline-primary btn-sm mt-auto"
        >
            Ver libro
        </a>

    </div>

</div>

</div>

<?php } ?>

</div>

</section>

<?php } ?>
</main>

<footer class="py-4 mt-5">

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