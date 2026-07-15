<?php

session_start();

if (!isset($_SESSION["usuario"])) {
    header("Location: login.php");
    exit;
}

$rolSesion = $_SESSION["usuario"]["rol"] ?? "Usuario";

if ($rolSesion !== "Administrador") {
    header("Location: dashboard.php");
    exit;
}

require "config/conexion_mongodb.php";

$usuarios = [];
$error = "";

try {

    $usuarios = mongo_find(
        "usuarios",
        [],
        [
            "sort" => [
                "fecha_creacion" => -1
            ]
        ]
    );

} catch (Throwable $e) {

    $error = "No fue posible cargar los usuarios.";

}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Usuarios</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

</head>

<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-3">

        <h1>👤 Usuarios</h1>

        <a
            href="dashboard.php"
            class="btn btn-secondary"
        >
            Volver al panel
        </a>

    </div>

    <hr>

    <?php if (isset($_GET["mensaje"])) { ?>

        <?php if ($_GET["mensaje"] === "creado") { ?>

            <div class="alert alert-success">
                Usuario registrado correctamente.
            </div>

        <?php } ?>

        <?php if ($_GET["mensaje"] === "actualizado") { ?>

            <div class="alert alert-success">
                Usuario actualizado correctamente.
            </div>

        <?php } ?>

        <?php if ($_GET["mensaje"] === "eliminado") { ?>

            <div class="alert alert-success">
                Usuario eliminado correctamente.
            </div>

        <?php } ?>

    <?php } ?>

    <?php if ($error !== "") { ?>

        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php } ?>

    <a
        href="agregar_usuario.php"
        class="btn btn-success mb-3"
    >
        Agregar usuario
    </a>

    <div class="table-responsive">

        <table class="table table-bordered table-hover align-middle bg-white">

            <thead class="table-dark">

                <tr>
                    <th>Nombre</th>
                    <th>Correo</th>
                    <th>Rol</th>
                    <th>Estado</th>
                    <th>Fecha de creación</th>
                    <th>Acciones</th>
                </tr>

            </thead>

            <tbody>

            <?php if (empty($usuarios)) { ?>

                <tr>

                    <td colspan="6" class="text-center">
                        No existen usuarios registrados.
                    </td>

                </tr>

            <?php } ?>

            <?php foreach ($usuarios as $usuario) { ?>

                <?php

                $id = isset($usuario->_id)
                    ? (string) $usuario->_id
                    : "";

                $nombre = $usuario->nombre ?? "";
                $correo = $usuario->correo ?? "";
                $rol = $usuario->rol ?? "Usuario";
                $estado = $usuario->estado ?? "";

                ?>

                <tr>

                    <td>
                        <?= htmlspecialchars($nombre) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($correo) ?>
                    </td>

                    <td>

                        <?php if ($rol === "Administrador") { ?>

                            <span class="badge bg-primary">
                                Administrador
                            </span>

                        <?php } else { ?>

                            <span class="badge bg-info text-dark">
                                Usuario
                            </span>

                        <?php } ?>

                    </td>

                    <td>

                        <?php if ($estado === "Activo") { ?>

                            <span class="badge bg-success">
                                Activo
                            </span>

                        <?php } else { ?>

                            <span class="badge bg-secondary">
                                <?= htmlspecialchars($estado) ?>
                            </span>

                        <?php } ?>

                    </td>

                    <td>

                        <?php

                        if (isset($usuario->fecha_creacion)) {

                            echo $usuario
                                ->fecha_creacion
                                ->toDateTime()
                                ->format("d-m-Y H:i");

                        } else {

                            echo "Sin fecha";

                        }

                        ?>

                    </td>

                    <td>

                        <a
                            href="editar_usuario.php?id=<?= urlencode($id) ?>"
                            class="btn btn-warning btn-sm"
                        >
                            Editar
                        </a>

                        <?php if ($id !== ($_SESSION["usuario"]["id"] ?? "")) { ?>

                            <a
                                href="eliminar_usuario.php?id=<?= urlencode($id) ?>"
                                class="btn btn-danger btn-sm"
                                onclick="return confirm('¿Seguro que deseas eliminar este usuario?');"
                            >
                                Eliminar
                            </a>

                        <?php } else { ?>

                            <span class="text-muted small">
                                Sesión actual
                            </span>

                        <?php } ?>

                    </td>

                </tr>

            <?php } ?>

            </tbody>

        </table>

    </div>

</div>

</body>

</html>