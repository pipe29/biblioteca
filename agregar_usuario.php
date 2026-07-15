<?php

session_start();

if (!isset($_SESSION["usuario"])) {
    header("Location: login.php");
    exit;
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

    <title>Agregar Usuario</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

</head>

<body class="bg-light">

<div class="container py-5">

    <div class="row justify-content-center">

        <div class="col-md-8 col-lg-6">

            <div class="card shadow-sm border-0">

                <div class="card-body p-4">

                    <div class="d-flex justify-content-between align-items-center mb-3">

                        <h2 class="mb-0">
                            👤 Agregar usuario
                        </h2>

                        <a
                            href="usuarios.php"
                            class="btn btn-outline-secondary btn-sm"
                        >
                            Volver
                        </a>

                    </div>

                    <hr>

                    <form
                        action="guardar_usuario.php"
                        method="POST"
                        autocomplete="off"
                    >

                        <div class="mb-3">

                            <label
                                for="nombre"
                                class="form-label"
                            >
                                Nombre completo
                            </label>

                            <input
                                type="text"
                                id="nombre"
                                name="nombre"
                                class="form-control"
                                maxlength="100"
                                required
                                autofocus
                            >

                        </div>

                        <div class="mb-3">

                            <label
                                for="correo"
                                class="form-label"
                            >
                                Correo electrónico
                            </label>

                            <input
                                type="email"
                                id="correo"
                                name="correo"
                                class="form-control"
                                maxlength="150"
                                required
                            >

                        </div>

                        <div class="mb-3">

                            <label
                                for="password"
                                class="form-label"
                            >
                                Contraseña
                            </label>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control"
                                minlength="6"
                                required
                            >

                            <div class="form-text">
                                Debe tener al menos 6 caracteres.
                            </div>

                        </div>

                        <div class="mb-3">

                            <label
                                for="rol"
                                class="form-label"
                            >
                                Rol
                            </label>

                            <select
                                id="rol"
                                name="rol"
                                class="form-select"
                                required
                            >
                                <option value="">Seleccione un rol</option>
                                <option value="Administrador">
                                    Administrador
                                </option>
                                <option value="Usuario">
                                    Usuario
                                </option>
                            </select>

                        </div>

                        <div class="mb-4">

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
                                required
                            >
                                <option value="Activo">
                                    Activo
                                </option>
                                <option value="Inactivo">
                                    Inactivo
                                </option>
                            </select>

                        </div>

                        <button
                            type="submit"
                            class="btn btn-success w-100"
                        >
                            Guardar usuario
                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>

</body>

</html>
