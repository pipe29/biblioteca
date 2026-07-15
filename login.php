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

$error = $_GET["error"] ?? "";
$registro = $_GET["registro"] ?? "";

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Biblioteca Inteligente | Iniciar sesión</title>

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
                    rgba(15, 23, 42, 0.96),
                    rgba(30, 41, 59, 0.92)
                ),
                url(
                    "https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=1600&q=80"
                );
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
        }

        .login-container {
            min-height: 100vh;
            padding-top: 30px;
            padding-bottom: 30px;
        }

        .login-card {
            border: none;
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.35);
        }

        .login-header {
            background: linear-gradient(
                135deg,
                #2563eb,
                #4f46e5
            );
            color: white;
            padding: 35px 25px;
            text-align: center;
        }

        .login-icon {
            font-size: 52px;
            margin-bottom: 10px;
        }

        .login-body {
            padding: 35px;
            background-color: #ffffff;
        }

        .form-control {
            min-height: 48px;
            border-radius: 12px;
        }

        .form-control:focus {
            border-color: #4f46e5;
            box-shadow:
                0 0 0 0.2rem rgba(79, 70, 229, 0.15);
        }

        .btn-login {
            min-height: 48px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(
                135deg,
                #2563eb,
                #4f46e5
            );
            font-weight: 600;
        }

        .btn-login:hover {
            background: linear-gradient(
                135deg,
                #1d4ed8,
                #4338ca
            );
        }

        .subtitle {
            color: rgba(255, 255, 255, 0.85);
            margin-bottom: 0;
        }

        .footer-text {
            font-size: 14px;
            color: #6c757d;
            text-align: center;
            margin-top: 25px;
        }

    </style>

</head>

<body>

<div class="container">

    <div
        class="row login-container justify-content-center align-items-center"
    >

        <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">

            <div class="card login-card">

                <div class="login-header">

                    <div class="login-icon">
                        📚
                    </div>

                    <h2 class="fw-bold mb-2">
                        Biblioteca Inteligente
                    </h2>

                    <p class="subtitle">
                        Gestión de libros y recomendaciones personalizadas
                    </p>

                </div>

                <div class="login-body">

                    <h4 class="text-center fw-bold mb-4">
                        Iniciar sesión
                    </h4>

                    <?php if ($registro === "ok") { ?>

                        <div class="alert alert-success">
                            Tu cuenta fue creada correctamente.
                            Ya puedes iniciar sesión.
                        </div>

                    <?php } ?>

                    <?php if ($error === "credenciales") { ?>

                        <div class="alert alert-danger">
                            Correo o contraseña incorrectos.
                        </div>

                    <?php } ?>

                    <?php if ($error === "campos") { ?>

                        <div class="alert alert-warning">
                            Debes completar todos los campos.
                        </div>

                    <?php } ?>

                    <?php if ($error === "sistema") { ?>

                        <div class="alert alert-danger">
                            Ocurrió un error al iniciar sesión.
                        </div>

                    <?php } ?>

                    <?php if ($error === "inactivo") { ?>

                        <div class="alert alert-warning">
                            Tu cuenta se encuentra inactiva.
                        </div>

                    <?php } ?>

                    <form
                        action="controllers/procesar_login.php"
                        method="POST"
                        autocomplete="off"
                    >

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
                                placeholder="ejemplo@correo.cl"
                                maxlength="150"
                                required
                                autofocus
                            >

                        </div>

                        <div class="mb-4">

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
                                    placeholder="Ingresa tu contraseña"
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

                        <button
                            type="submit"
                            class="btn btn-primary btn-login w-100"
                        >
                            Ingresar al sistema
                        </button>

                    </form>

                    <div class="text-center mt-4">

                        <span class="text-muted">
                            ¿Aún no tienes una cuenta?
                        </span>

                        <a
                            href="registro.php"
                            class="fw-semibold text-decoration-none"
                        >
                            Registrarse
                        </a>

                        <br>

                        <a
                            href="index.php"
                            class="small text-decoration-none"
                        >
                            Volver al inicio
                        </a>

                    </div>

                    <div class="footer-text">

                        Sistema académico con integración de MongoDB y Neo4j

                        <br>

                        © <?= date("Y") ?> Biblioteca Inteligente

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

<script>

    const botonMostrar = document.getElementById("mostrarPassword");
    const campoPassword = document.getElementById("password");

    botonMostrar.addEventListener("click", function () {

        if (campoPassword.type === "password") {

            campoPassword.type = "text";
            botonMostrar.textContent = "Ocultar";

        } else {

            campoPassword.type = "password";
            botonMostrar.textContent = "Mostrar";

        }

    });

</script>

</body>

</html> 