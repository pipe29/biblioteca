<?php

session_start();

if (isset($_SESSION["usuario"])) {

    $rolUsuario = $_SESSION["usuario"]["rol"] ?? "Usuario";

    if ($rolUsuario === "Administrador") {
        header("Location: dashboard.php");
    } else {
        header("Location: catalogo.php");
    }

    exit;
}

$error = trim($_GET["error"] ?? "");
$correoAnterior = trim($_GET["correo"] ?? "");
$nombreAnterior = trim($_GET["nombre"] ?? "");

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Crear cuenta | Biblioteca Inteligente</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            min-height: 100vh;
            background:
                linear-gradient(
                    135deg,
                    rgba(15, 23, 42, .96),
                    rgba(37, 99, 235, .88)
                ),
                url(
                    "https://images.unsplash.com/photo-1524995997946-a1c2e315a42f?auto=format&fit=crop&w=1800&q=80"
                );
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
        }

        .registro-container {
            min-height: 100vh;
            padding-top: 40px;
            padding-bottom: 40px;
        }

        .registro-card {
            border: none;
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 22px 60px rgba(0, 0, 0, .35);
        }

        .registro-header {
            background: linear-gradient(
                135deg,
                #2563eb,
                #4f46e5
            );
            color: white;
            padding: 32px;
        }

        .registro-body {
            background: white;
            padding: 35px;
        }

        .form-control {
            min-height: 48px;
            border-radius: 11px;
        }

        .form-control:focus {
            border-color: #4f46e5;
            box-shadow:
                0 0 0 .2rem rgba(79, 70, 229, .15);
        }

        .btn-registro {
            min-height: 48px;
            border: none;
            border-radius: 11px;
            background: linear-gradient(
                135deg,
                #2563eb,
                #4f46e5
            );
            font-weight: 600;
        }

        .btn-registro:hover {
            background: linear-gradient(
                135deg,
                #1d4ed8,
                #4338ca
            );
        }

        .password-info {
            background: #f8fafc;
            border-left: 4px solid #4f46e5;
            border-radius: 8px;
            padding: 12px;
            font-size: 14px;
        }

        .volver-inicio {
            color: white;
            text-decoration: none;
        }

        .volver-inicio:hover {
            color: #dbeafe;
        }

    </style>

</head>

<body>

<div class="container">

    <div
        class="row registro-container justify-content-center align-items-center"
    >

        <div class="col-12 col-md-9 col-lg-7 col-xl-6">

            <div class="mb-3">

                <a
                    href="index.php"
                    class="volver-inicio"
                >
                    ← Volver al inicio
                </a>

            </div>

            <div class="card registro-card">

                <div class="registro-header">

                    <h2 class="fw-bold mb-2">
                        📚 Crear cuenta
                    </h2>

                    <p class="mb-0 opacity-75">
                        Regístrate para solicitar libros, publicar reseñas
                        y recibir recomendaciones personalizadas.
                    </p>

                </div>

                <div class="registro-body">

                    <?php if ($error === "campos") { ?>

                        <div class="alert alert-warning">
                            Debes completar todos los campos obligatorios.
                        </div>

                    <?php } ?>

                    <?php if ($error === "correo") { ?>

                        <div class="alert alert-warning">
                            El correo ingresado no es válido.
                        </div>

                    <?php } ?>

                    <?php if ($error === "correo_existente") { ?>

                        <div class="alert alert-danger">
                            Ya existe una cuenta registrada con ese correo.
                        </div>

                    <?php } ?>

                    <?php if ($error === "password") { ?>

                        <div class="alert alert-warning">
                            La contraseña debe tener al menos 8 caracteres,
                            una letra y un número.
                        </div>

                    <?php } ?>

                    <?php if ($error === "confirmacion") { ?>

                        <div class="alert alert-warning">
                            Las contraseñas no coinciden.
                        </div>

                    <?php } ?>

                    <?php if ($error === "terminos") { ?>

                        <div class="alert alert-warning">
                            Debes aceptar los términos de uso.
                        </div>

                    <?php } ?>

                    <?php if ($error === "sistema") { ?>

                        <div class="alert alert-danger">
                            No fue posible crear la cuenta.
                            Inténtalo nuevamente.
                        </div>

                    <?php } ?>

                    <form
                        action="procesar_registro.php"
                        method="POST"
                        autocomplete="off"
                    >

                        <div class="mb-3">

                            <label
                                for="nombre"
                                class="form-label fw-semibold"
                            >
                                Nombre completo
                            </label>

                            <input
                                type="text"
                                id="nombre"
                                name="nombre"
                                class="form-control"
                                maxlength="120"
                                value="<?=
                                    htmlspecialchars(
                                        $nombreAnterior,
                                        ENT_QUOTES,
                                        "UTF-8"
                                    )
                                ?>"
                                placeholder="Ejemplo: Felipe Espinoza"
                                required
                                autofocus
                            >

                        </div>

                        <div class="mb-3">

                            <label
                                for="correo"
                                class="form-label fw-semibold"
                            >
                                Correo electrónico
                            </label>

                            <input
                                type="email"
                                id="correo"
                                name="correo"
                                class="form-control"
                                maxlength="150"
                                value="<?=
                                    htmlspecialchars(
                                        $correoAnterior,
                                        ENT_QUOTES,
                                        "UTF-8"
                                    )
                                ?>"
                                placeholder="ejemplo@correo.cl"
                                required
                            >

                        </div>

                        <div class="mb-3">

                            <label
                                for="telefono"
                                class="form-label fw-semibold"
                            >
                                Teléfono
                            </label>

                            <input
                                type="tel"
                                id="telefono"
                                name="telefono"
                                class="form-control"
                                maxlength="20"
                                placeholder="+56 9 1234 5678"
                            >

                            <div class="form-text">
                                Campo opcional.
                            </div>

                        </div>

                        <div class="row">

                            <div class="col-md-6 mb-3">

                                <label
                                    for="password"
                                    class="form-label fw-semibold"
                                >
                                    Contraseña
                                </label>

                                <div class="input-group">

                                    <input
                                        type="password"
                                        id="password"
                                        name="password"
                                        class="form-control"
                                        minlength="8"
                                        required
                                    >

                                    <button
                                        type="button"
                                        class="btn btn-outline-secondary"
                                        id="mostrarPassword"
                                    >
                                        Mostrar
                                    </button>

                                </div>

                            </div>

                            <div class="col-md-6 mb-3">

                                <label
                                    for="confirmar_password"
                                    class="form-label fw-semibold"
                                >
                                    Confirmar contraseña
                                </label>

                                <div class="input-group">

                                    <input
                                        type="password"
                                        id="confirmar_password"
                                        name="confirmar_password"
                                        class="form-control"
                                        minlength="8"
                                        required
                                    >

                                    <button
                                        type="button"
                                        class="btn btn-outline-secondary"
                                        id="mostrarConfirmacion"
                                    >
                                        Mostrar
                                    </button>

                                </div>

                            </div>

                        </div>

                        <div class="password-info mb-3">

                            La contraseña debe incluir:

                            <ul class="mb-0 mt-2">
                                <li>Al menos 8 caracteres.</li>
                                <li>Al menos una letra.</li>
                                <li>Al menos un número.</li>
                            </ul>

                        </div>

                        <div class="form-check mb-4">

                            <input
                                class="form-check-input"
                                type="checkbox"
                                value="1"
                                id="terminos"
                                name="terminos"
                                required
                            >

                            <label
                                class="form-check-label"
                                for="terminos"
                            >
                                Acepto los términos de uso
                                y el tratamiento básico de mis datos
                                para la gestión de la biblioteca.
                            </label>

                        </div>

                        <button
                            type="submit"
                            class="btn btn-primary btn-registro w-100"
                        >
                            Crear cuenta
                        </button>

                    </form>

                    <hr class="my-4">

                    <p class="text-center mb-0">

                        ¿Ya tienes una cuenta?

                        <a
                            href="login.php"
                            class="fw-semibold"
                        >
                            Iniciar sesión
                        </a>

                    </p>

                </div>

            </div>

        </div>

    </div>

</div>

<script>

    function configurarVisibilidad(
        botonId,
        campoId
    ) {

        const boton = document.getElementById(botonId);
        const campo = document.getElementById(campoId);

        boton.addEventListener("click", function () {

            if (campo.type === "password") {

                campo.type = "text";
                boton.textContent = "Ocultar";

            } else {

                campo.type = "password";
                boton.textContent = "Mostrar";

            }

        });

    }

    configurarVisibilidad(
        "mostrarPassword",
        "password"
    );

    configurarVisibilidad(
        "mostrarConfirmacion",
        "confirmar_password"
    );

</script>

</body>

</html>