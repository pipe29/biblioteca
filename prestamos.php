<?php

session_start();

if (!isset($_SESSION["usuario"])) {
    header("Location: login.php");
    exit;
}

$rolUsuario = $_SESSION["usuario"]["rol"] ?? "Usuario";

if ($rolUsuario !== "Administrador") {
    header("Location: dashboard.php");
    exit;
}

require "config/conexion_mongodb.php";
require "config/actualizar_atrasados.php";

actualizarPrestamosAtrasados();

$estadoFiltro = trim($_GET["estado"] ?? "");
$buscar = trim($_GET["buscar"] ?? "");

$prestamos = [];
$error = "";

$filtro = [];

if ($estadoFiltro !== "") {
    $filtro["estado"] = $estadoFiltro;
}

if ($buscar !== "") {
    $filtro['$or'] = [
        [
            "usuario_nombre" => [
                '$regex' => preg_quote($buscar, '/'),
                '$options' => 'i'
            ]
        ],
        [
            "usuario_correo" => [
                '$regex' => preg_quote($buscar, '/'),
                '$options' => 'i'
            ]
        ],
        [
            "libro_titulo" => [
                '$regex' => preg_quote($buscar, '/'),
                '$options' => 'i'
            ]
        ],
        [
            "libro_codigo" => [
                '$regex' => preg_quote($buscar, '/'),
                '$options' => 'i'
            ]
        ]
    ];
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

    $error = "No fue posible cargar los préstamos.";

    error_log(
        "Error en prestamos.php: " .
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

function formatearFecha($fecha)
{
    if ($fecha instanceof MongoDB\BSON\UTCDateTime) {
        return $fecha
            ->toDateTime()
            ->setTimezone(new DateTimeZone("America/Santiago"))
            ->format("d-m-Y H:i");
    }

    return "Sin fecha";
}

function claseEstadoPrestamo($estado)
{
    if ($estado === "Solicitado") {
        return "bg-info text-dark";
    }

    if ($estado === "Aprobado") {
        return "bg-primary";
    }

    if ($estado === "Prestado") {
        return "bg-warning text-dark";
    }

    if ($estado === "Devuelto") {
        return "bg-success";
    }

    if ($estado === "Rechazado") {
        return "bg-danger";
    }

    if ($estado === "Atrasado") {
        return "bg-dark";
    }

    return "bg-secondary";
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

    <title>Préstamos | Biblioteca Inteligente</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background: #f4f6f9;
            min-height: 100vh;
        }

        .encabezado {
            background: linear-gradient(
                135deg,
                #0f766e,
                #0d9488
            );
            color: white;
            border-radius: 18px;
            padding: 25px;
            box-shadow: 0 10px 25px rgba(13, 148, 136, .18);
        }

        .filtros {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 18px rgba(0, 0, 0, .07);
        }

        .tabla-contenedor {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 18px rgba(0, 0, 0, .07);
        }

    </style>

</head>

<body>

<div class="container py-5">

    <div class="encabezado mb-4">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

            <div>

                <h1 class="mb-1">
                    📦 Gestión de préstamos
                </h1>

                <p class="mb-0">
                    Administra solicitudes, entregas y devoluciones.
                </p>

            </div>

            <a
                href="dashboard.php"
                class="btn btn-light"
            >
                Volver al panel
            </a>

        </div>

    </div>

    <?php if (isset($_GET["mensaje"])) { ?>

        <?php if ($_GET["mensaje"] === "aprobado") { ?>

            <div class="alert alert-success">
                Préstamo aprobado correctamente.
            </div>

        <?php } ?>

        <?php if ($_GET["mensaje"] === "rechazado") { ?>

            <div class="alert alert-warning">
                Solicitud rechazada correctamente.
            </div>

        <?php } ?>

        <?php if ($_GET["mensaje"] === "devuelto") { ?>

            <div class="alert alert-success">
                Devolución registrada correctamente.
            </div>

        <?php } ?>

    <?php } ?>

    <?php if ($error !== "") { ?>

        <div class="alert alert-danger">
            <?= escapar($error) ?>
        </div>

    <?php } ?>

    <form
        method="GET"
        action="prestamos.php"
        class="filtros mb-4"
    >

        <div class="row g-3">

            <div class="col-md-7">

                <label
                    for="buscar"
                    class="form-label"
                >
                    Buscar
                </label>

                <input
                    type="text"
                    id="buscar"
                    name="buscar"
                    class="form-control"
                    placeholder="Usuario, correo, libro o código"
                    value="<?= escapar($buscar) ?>"
                >

            </div>

            <div class="col-md-3">

                <label
                    for="estado"
                    class="form-label"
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

                    <?php
                    $estados = [
                        "Solicitado",
    "Aprobado",
    "Prestado",
    "Devolución solicitada",
    "Devuelto",
    "Rechazado",
    "Atrasado"
                    ];
                    ?>

                    <?php foreach ($estados as $estado) { ?>

                        <option
                            value="<?= escapar($estado) ?>"
                            <?= $estadoFiltro === $estado ? "selected" : "" ?>
                        >
                            <?= escapar($estado) ?>
                        </option>

                    <?php } ?>

                </select>

            </div>

            <div class="col-md-2 d-flex align-items-end gap-2">

                <button
                    type="submit"
                    class="btn btn-primary flex-grow-1"
                >
                    Filtrar
                </button>

                <a
                    href="prestamos.php"
                    class="btn btn-outline-secondary"
                >
                    Limpiar
                </a>

            </div>

        </div>

    </form>

    <div class="tabla-contenedor">

        <div class="table-responsive">

            <table class="table table-bordered table-hover align-middle">

                <thead class="table-dark">

                    <tr>
                        <th>Usuario</th>
                        <th>Libro</th>
                        <th>Fecha solicitud</th>
                        <th>Fecha límite</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (empty($prestamos)) { ?>

                    <tr>

                        <td
                            colspan="6"
                            class="text-center"
                        >
                            No existen préstamos registrados.
                        </td>

                    </tr>

                <?php } ?>

                <?php foreach ($prestamos as $prestamo) { ?>

                    <?php

                    $id = isset($prestamo->_id)
                        ? (string) $prestamo->_id
                        : "";

                    $usuarioNombre = $prestamo->usuario_nombre ?? "";
                    $usuarioCorreo = $prestamo->usuario_correo ?? "";

                    $libroTitulo = $prestamo->libro_titulo ?? "";
                    $libroCodigo = $prestamo->libro_codigo ?? "";

                    $estado = $prestamo->estado ?? "Solicitado";

                    ?>

                    <tr>

                        <td>

                            <strong>
                                <?= escapar($usuarioNombre) ?>
                            </strong>

                            <br>

                            <small class="text-muted">
                                <?= escapar($usuarioCorreo) ?>
                            </small>

                        </td>

                        <td>

                            <strong>
                                <?= escapar($libroTitulo) ?>
                            </strong>

                            <br>

                            <small class="text-muted">
                                <?= escapar($libroCodigo) ?>
                            </small>

                        </td>

                        <td>
                            <?= formatearFecha(
                                $prestamo->fecha_solicitud ?? null
                            ) ?>
                        </td>

                        <td>
                            <?= formatearFecha(
                                $prestamo->fecha_limite ?? null
                            ) ?>
                        </td>

                        <td>

                            <span
                                class="badge <?= claseEstadoPrestamo($estado) ?>"
                            >
                                <?= escapar($estado) ?>
                            </span>

                        </td>

                        <td>

                            <?php if ($estado === "Solicitado") { ?>

                                <a
                                    href="aprobar_prestamo.php?id=<?= urlencode($id) ?>"
                                    class="btn btn-success btn-sm"
                                    onclick="return confirm('¿Aprobar esta solicitud?');"
                                >
                                    Aprobar
                                </a>

                                <a
                                    href="rechazar_prestamo.php?id=<?= urlencode($id) ?>"
                                    class="btn btn-danger btn-sm"
                                    onclick="return confirm('¿Rechazar esta solicitud?');"
                                >
                                    Rechazar
                                </a>

                            <?php } ?>

                            <?php if (
                                $estado === "Aprobado" ||
                                $estado === "Prestado" ||
                                $estado === "Atrasado"
                            ) { ?>

                                <a
                                    href="registrar_devolucion.php?id=<?= urlencode($id) ?>"
                                    class="btn btn-primary btn-sm"
                                    onclick="return confirm('¿Registrar la devolución de este libro?');"
                                >
                                    Registrar devolución
                                </a>

                            <?php } ?>

                            <?php if (
                                $estado === "Devuelto" ||
                                $estado === "Rechazado"
                            ) { ?>

                                <span class="text-muted">
                                    Sin acciones
                                </span>

                            <?php } ?>

                        </td>

                    </tr>

                <?php } ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>

</html>