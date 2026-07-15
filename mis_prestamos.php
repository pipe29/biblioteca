<?php

session_start();

if (!isset($_SESSION["usuario"])) {
    header("Location: login.php");
    exit;
}

$usuarioSesion = $_SESSION["usuario"];

$usuarioId = trim((string) ($usuarioSesion["id"] ?? ""));
$nombreUsuario = trim((string) ($usuarioSesion["nombre"] ?? "Usuario"));
$rolUsuario = trim((string) ($usuarioSesion["rol"] ?? "Usuario"));

if ($rolUsuario === "Administrador") {
    header("Location: prestamos.php");
    exit;
}

if ($usuarioId === "") {
    session_destroy();
    header("Location: login.php?error=sistema");
    exit;
}

require "config/conexion_mongodb.php";
require "config/actualizar_atrasados.php";

actualizarPrestamosAtrasados();

$estadoFiltro = trim($_GET["estado"] ?? "");

$prestamos = [];
$error = "";

$filtro = [
    "usuario_id" => $usuarioId
];

if ($estadoFiltro !== "") {
    $filtro["estado"] = $estadoFiltro;
}

try {

    $prestamos = mongo_find(
        "prestamos",
        $filtro,
        [
            "sort" => [
                "fecha_solicitud" => -1
            ]
        ]
    );

} catch (Throwable $e) {

    $error = "No fue posible cargar tus préstamos.";

    error_log(
        "Error en mis_prestamos.php: " .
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

function formatearFechaPrestamo($fecha, $incluirHora = false)
{
    if (!$fecha instanceof MongoDB\BSON\UTCDateTime) {
        return "Sin fecha";
    }

    $formato = $incluirHora
        ? "d-m-Y H:i"
        : "d-m-Y";

    return $fecha
        ->toDateTime()
        ->setTimezone(
            new DateTimeZone("America/Santiago")
        )
        ->format($formato);
}

function claseEstadoPrestamoUsuario($estado)
{
    if ($estado === "Solicitado") {
        return "estado-solicitado";
    }

    if ($estado === "Aprobado") {
        return "estado-aprobado";
    }

    if ($estado === "Prestado") {
        return "estado-prestado";
    }

    if ($estado === "Devuelto") {
        return "estado-devuelto";
    }

    if ($estado === "Rechazado") {
        return "estado-rechazado";
    }

    if ($estado === "Atrasado") {
        return "estado-atrasado";
    }
    if ($estado === "Devolución solicitada") {
        return "estado-devolucion";
    }

    return "estado-desconocido";
}

function iconoEstadoPrestamoUsuario($estado)
{
    if ($estado === "Solicitado") {
        return "🟡";
    }

    if ($estado === "Aprobado") {
        return "🔵";
    }

    if ($estado === "Prestado") {
        return "📘";
    }

    if ($estado === "Devuelto") {
        return "🟢";
    }

    if ($estado === "Rechazado") {
        return "🔴";
    }

    if ($estado === "Atrasado") {
        return "⏰";
    }
    if ($estado === "Devolución solicitada") {
        return "📦";
    }

    return "⚪";
}

function diasRestantesPrestamo($fechaLimite)
{
    if (!$fechaLimite instanceof MongoDB\BSON\UTCDateTime) {
        return null;
    }

    $zonaHoraria = new DateTimeZone("America/Santiago");

    $hoy = new DateTime("today", $zonaHoraria);

    $limite = $fechaLimite
        ->toDateTime()
        ->setTimezone($zonaHoraria);

    $limite->setTime(0, 0, 0);

    $diferencia = $hoy->diff($limite);

    $dias = (int) $diferencia->format("%r%a");

    return $dias;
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

    <title>Mis préstamos | Biblioteca Inteligente</title>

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
        .estado-devolucion {
    background: #cffafe;
    color: #155e75;
}
        .encabezado {
            background: linear-gradient(
                135deg,
                #0f766e,
                #2563eb
            );
            color: white;
            padding: 42px 0;
        }

        .filtros {
            background: white;
            border-radius: 16px;
            padding: 20px;
            margin-top: -25px;
            position: relative;
            z-index: 5;
            box-shadow: 0 12px 28px rgba(0, 0, 0, .10);
        }

        .prestamo-card {
            border: none;
            border-radius: 18px;
            overflow: hidden;
            height: 100%;
            transition: transform .2s, box-shadow .2s;
        }

        .prestamo-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 14px 30px rgba(0, 0, 0, .13);
        }

        .portada,
        .portada-vacia {
            width: 100%;
            height: 290px;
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
            font-size: 68px;
        }

        .estado {
            display: inline-block;
            border-radius: 999px;
            padding: 7px 11px;
            font-size: 13px;
            font-weight: 700;
        }

        .estado-solicitado {
            background: #fef3c7;
            color: #92400e;
        }

        .estado-aprobado {
            background: #dbeafe;
            color: #1e40af;
        }

        .estado-prestado {
            background: #e0e7ff;
            color: #3730a3;
        }

        .estado-devuelto {
            background: #dcfce7;
            color: #166534;
        }

        .estado-rechazado {
            background: #fee2e2;
            color: #991b1b;
        }

        .estado-atrasado {
            background: #111827;
            color: white;
        }

        .estado-desconocido {
            background: #e5e7eb;
            color: #374151;
        }

        .fecha-box {
            background: #f8fafc;
            border-radius: 10px;
            padding: 10px;
            font-size: 14px;
        }

        .aviso-vencimiento {
            border-radius: 10px;
            padding: 10px;
            font-size: 14px;
            font-weight: 600;
        }

        .aviso-normal {
            background: #ecfdf5;
            color: #166534;
        }

        .aviso-proximo {
            background: #fff7ed;
            color: #9a3412;
        }

        .aviso-atrasado {
            background: #fee2e2;
            color: #991b1b;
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
                        class="nav-link active"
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
            📖 Mis préstamos
        </h1>

        <p class="mb-0 fs-5 opacity-75">
            Consulta tus solicitudes, fechas límite y devoluciones.
        </p>

    </div>

</section>

<div class="container">

    <form
        method="GET"
        action="mis_prestamos.php"
        class="filtros"
    >

        <div class="row g-3 align-items-end">

            <div class="col-md-9">

                <label
                    for="estado"
                    class="form-label fw-semibold"
                >
                    Filtrar por estado
                </label>

                <select
                    id="estado"
                    name="estado"
                    class="form-select"
                >

                    <option value="">
                        Todos los estados
                    </option>

                    <?php

                    $estadosDisponibles = [
                        "Solicitado",
                        "Aprobado",
                        "Prestado",
                        "Devolución solicitada",
                        "Devuelto",
                        "Rechazado",
                        "Atrasado"
                    ];

                    ?>

                    <?php foreach ($estadosDisponibles as $estado) { ?>

                        <option
                            value="<?= escapar($estado) ?>"
                            <?= $estadoFiltro === $estado
                                ? "selected"
                                : "" ?>
                        >
                            <?= escapar($estado) ?>
                        </option>

                    <?php } ?>

                </select>

            </div>

            <div class="col-md-3 d-flex gap-2">

                <button
                    type="submit"
                    class="btn btn-primary flex-grow-1"
                >
                    Filtrar
                </button>

                <a
                    href="mis_prestamos.php"
                    class="btn btn-outline-secondary"
                >
                    Limpiar
                </a>

            </div>

        </div>

    </form>

</div>

<main class="container py-5">

    <?php if ($error !== "") { ?>

        <div class="alert alert-danger">
            <?= escapar($error) ?>
        </div>

    <?php } ?>

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h2 class="fw-bold mb-0">
            Historial
        </h2>

        <span class="text-muted">
            <?= count($prestamos) ?>
            préstamo<?= count($prestamos) === 1 ? "" : "s" ?>
        </span>

    </div>

    <div class="row g-4">

        <?php if (empty($prestamos)) { ?>

            <div class="col-12">

                <div class="alert alert-info text-center py-4">

                    No tienes préstamos registrados.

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

        <?php foreach ($prestamos as $prestamo) { ?>

            <?php

            $idPrestamo = isset($prestamo->_id)
                ? (string) $prestamo->_id
                : "";

            $libroId = trim(
                (string) ($prestamo->libro_id ?? "")
            );

            $titulo = trim(
                (string) ($prestamo->libro_titulo ?? "Sin título")
            );

            $codigo = trim(
                (string) ($prestamo->libro_codigo ?? "")
            );

            $autor = trim(
                (string) ($prestamo->libro_autor ?? "")
            );

            $imagen = trim(
                (string) ($prestamo->libro_imagen ?? "")
            );

            $estado = trim(
                (string) ($prestamo->estado ?? "Solicitado")
            );

            $fechaSolicitud = $prestamo->fecha_solicitud ?? null;
            $fechaAprobacion = $prestamo->fecha_aprobacion ?? null;
            $fechaLimite = $prestamo->fecha_limite ?? null;
            $fechaDevolucion = $prestamo->fecha_devolucion ?? null;
            $fechaRechazo = $prestamo->fecha_rechazo ?? null;

            $diasRestantes = diasRestantesPrestamo(
                $fechaLimite
            );

            ?>

            <div class="col-md-6 col-xl-4">

                <div class="card prestamo-card shadow-sm">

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

                        <?php if ($autor !== "") { ?>

                            <p class="text-muted mb-2">
                                <?= escapar($autor) ?>
                            </p>

                        <?php } ?>

                        <?php if ($codigo !== "") { ?>

                            <p class="small mb-3">
                                <strong>Código:</strong>
                                <?= escapar($codigo) ?>
                            </p>

                        <?php } ?>

                        <p>

                            <span
                                class="estado <?= escapar(
                                    claseEstadoPrestamoUsuario($estado)
                                ) ?>"
                            >
                                <?= iconoEstadoPrestamoUsuario($estado) ?>
                                <?= escapar($estado) ?>
                            </span>

                        </p>

                        <div class="fecha-box mb-2">

                            <strong>Solicitud:</strong>

                            <?= formatearFechaPrestamo(
                                $fechaSolicitud,
                                true
                            ) ?>

                        </div>

                        <?php if (
                            $fechaAprobacion instanceof
                            MongoDB\BSON\UTCDateTime
                        ) { ?>

                            <div class="fecha-box mb-2">

                                <strong>Aprobación:</strong>

                                <?= formatearFechaPrestamo(
                                    $fechaAprobacion,
                                    true
                                ) ?>

                            </div>

                        <?php } ?>

                        <?php if (
                            $fechaLimite instanceof
                            MongoDB\BSON\UTCDateTime
                        ) { ?>

                            <div class="fecha-box mb-2">

                                <strong>Fecha límite:</strong>

                                <?= formatearFechaPrestamo(
                                    $fechaLimite
                                ) ?>

                            </div>

                        <?php } ?>

                        <?php if (
                            $fechaDevolucion instanceof
                            MongoDB\BSON\UTCDateTime
                        ) { ?>

                            <div class="fecha-box mb-2">

                                <strong>Devuelto:</strong>

                                <?= formatearFechaPrestamo(
                                    $fechaDevolucion,
                                    true
                                ) ?>

                            </div>

                        <?php } ?>

                        <?php if (
                            $fechaRechazo instanceof
                            MongoDB\BSON\UTCDateTime
                        ) { ?>

                            <div class="fecha-box mb-2">

                                <strong>Rechazado:</strong>

                                <?= formatearFechaPrestamo(
                                    $fechaRechazo,
                                    true
                                ) ?>

                            </div>

                        <?php } ?>

                        <?php if (
                            in_array(
                                $estado,
                                ["Prestado", "Aprobado", "Atrasado"],
                                true
                            ) &&
                            $diasRestantes !== null
                        ) { ?>

                            <?php if ($diasRestantes < 0) { ?>

                                <div class="aviso-vencimiento aviso-atrasado mb-3">

                                    Préstamo vencido hace

                                    <?= abs($diasRestantes) ?>

                                    día<?= abs($diasRestantes) === 1
                                        ? ""
                                        : "s" ?>.

                                </div>

                            <?php } ?>

                            <?php if (
                                $diasRestantes >= 0 &&
                                $diasRestantes <= 3
                            ) { ?>

                                <div class="aviso-vencimiento aviso-proximo mb-3">

                                    Quedan

                                    <?= $diasRestantes ?>

                                    día<?= $diasRestantes === 1
                                        ? ""
                                        : "s" ?>

                                    para devolver el libro.

                                </div>

                            <?php } ?>

                            <?php if ($diasRestantes > 3) { ?>

                                <div class="aviso-vencimiento aviso-normal mb-3">

                                    Quedan

                                    <?= $diasRestantes ?>

                                    días para la devolución.

                                </div>

                            <?php } ?>

                        <?php } ?>

                        <div class="mt-auto">

                            <?php if ($libroId !== "") { ?>

                                <a
                                    href="detalle_libro.php?id=<?= urlencode($libroId) ?>"
                                    class="btn btn-outline-primary btn-sm"
                                >
                                    Ver libro
                                </a>

                            <?php } ?>
                            <?php if ($estado === "Prestado") { ?>

<a
    href="solicitar_devolucion.php?id=<?= urlencode($idPrestamo) ?>"
    class="btn btn-success btn-sm"
    onclick="return confirm('¿Deseas solicitar la devolución anticipada de este libro?');"
>
    Solicitar devolución
</a>

<?php } ?>

<?php if ($estado === "Devolución solicitada") { ?>

<button
    type="button"
    class="btn btn-secondary btn-sm"
    disabled
>
    Esperando confirmación
</button>

<?php } ?>

                            <?php if ($estado === "Devuelto") { ?>

                                <a
                                    href="detalle_libro.php?id=<?= urlencode($libroId) ?>#resenas"
                                    class="btn btn-warning btn-sm"
                                >
                                    Escribir reseña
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