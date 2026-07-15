<?php

session_start();

if (!isset($_SESSION["usuario"])) {
    header("Location: login.php");
    exit;
}

require "config/conexion_mongodb.php";

$usuarioSesion = $_SESSION["usuario"];

$nombreUsuario = $usuarioSesion["nombre"] ?? "Usuario";
$rolUsuario = $usuarioSesion["rol"] ?? "Usuario";

$totalLibros = 0;
$totalUsuarios = 0;
$totalResenas = 0;
$error = "";

try {

    $libros = mongo_find("libros");
    $usuarios = mongo_find("usuarios");
    $resenas = mongo_find("resenas");

    $totalLibros = count($libros);
    $totalUsuarios = count($usuarios);
    $totalResenas = count($resenas);

} catch (Throwable $e) {

    $error = "No fue posible cargar las estadísticas del sistema.";

    error_log(
        "Error en dashboard: " .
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

    <title>Biblioteca Inteligente</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background: #f4f6f9;
            min-height: 100vh;
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 260px;
            height: 100vh;
            background: linear-gradient(
                180deg,
                #111827,
                #1f2937
            );
            padding: 20px 15px;
            overflow-y: auto;
            z-index: 1000;
        }

        .sidebar-title {
            color: white;
            text-align: center;
            margin-bottom: 10px;
        }

        .sidebar-user {
            color: #d1d5db;
            text-align: center;
            font-size: 14px;
            margin-bottom: 20px;
        }

        .sidebar a {
            color: #f9fafb;
            text-decoration: none;
            display: block;
            padding: 13px 15px;
            border-radius: 10px;
            margin-bottom: 7px;
            transition: 0.2s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #2563eb;
            transform: translateX(3px);
        }

        .logout-link {
            background: rgba(220, 53, 69, 0.15);
        }

        .logout-link:hover {
            background: #dc3545 !important;
        }

        .main {
            margin-left: 260px;
            padding: 30px;
        }

        .welcome-card {
            border: none;
            border-radius: 18px;
            background: linear-gradient(
                135deg,
                #2563eb,
                #4f46e5
            );
            color: white;
            padding: 30px;
            box-shadow: 0 12px 30px rgba(37, 99, 235, 0.2);
        }

        .stat-card {
            border: none;
            border-radius: 16px;
            transition: 0.2s;
            height: 100%;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.12);
        }

        .stat-icon {
            font-size: 48px;
        }

        .content-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
        }

        .badge-role {
            font-size: 13px;
            padding: 7px 12px;
        }

        @media (max-width: 991px) {

            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .main {
                margin-left: 0;
                padding: 20px;
            }
        }

    </style>

</head>

<body>

<div class="sidebar">

    <h3 class="sidebar-title">
        📚 Biblioteca
    </h3>

    <div class="sidebar-user">

        <?= htmlspecialchars($nombreUsuario) ?>

        <br>

        <span class="badge bg-primary badge-role">
            <?= htmlspecialchars($rolUsuario) ?>
        </span>

    </div>

    <hr class="text-white">

    <a
        href="dashboard.php"
        class="active"
    >
        🏠 Dashboard
    </a>

    <a href="libros.php">
        📖 Libros
    </a>

    <?php if ($rolUsuario === "Administrador") { ?>

        <a href="usuarios.php">
            👤 Usuarios
        </a>

        <a href="prestamos.php">
            📦 Gestión de préstamos
        </a>

    <?php } else { ?>

        <a href="catalogo.php">
            🔎 Catálogo
        </a>

        <a href="mis_prestamos.php">
            📚 Mis préstamos
        </a>

    <?php } ?>

    <a href="resenas.php">
        ⭐ Reseñas
    </a>

    <a href="recomendaciones.php">
        🤖 Recomendaciones
    </a>

    <a
        href="logout.php"
        class="logout-link"
    >
        🚪 Cerrar sesión
    </a>

</div>

<div class="main">

    <div class="welcome-card mb-4">

        <h2 class="fw-bold">
            Bienvenido,
            <?= htmlspecialchars($nombreUsuario) ?> 👋
        </h2>

        <p class="mb-0">

            Has ingresado como

            <strong>
                <?= htmlspecialchars($rolUsuario) ?>
            </strong>

        </p>

    </div>

    <?php if ($error !== "") { ?>

        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php } ?>

    <div class="row g-4 mb-4">

        <div class="col-md-4">

            <div class="card stat-card shadow-sm">

                <div class="card-body text-center p-4">

                    <div class="stat-icon">
                        📖
                    </div>

                    <h2 class="fw-bold">
                        <?= $totalLibros ?>
                    </h2>

                    <h5 class="text-muted">
                        Libros
                    </h5>

                    <a
                        href="libros.php"
                        class="btn btn-primary mt-2"
                    >
                        Ver libros
                    </a>

                </div>

            </div>

        </div>

        <?php if ($rolUsuario === "Administrador") { ?>

            <div class="col-md-4">

                <div class="card stat-card shadow-sm">

                    <div class="card-body text-center p-4">

                        <div class="stat-icon">
                            👤
                        </div>

                        <h2 class="fw-bold">
                            <?= $totalUsuarios ?>
                        </h2>

                        <h5 class="text-muted">
                            Usuarios
                        </h5>

                        <a
                            href="usuarios.php"
                            class="btn btn-success mt-2"
                        >
                            Ver usuarios
                        </a>

                    </div>

                </div>

            </div>

        <?php } ?>

        <div class="col-md-4">

            <div class="card stat-card shadow-sm">

                <div class="card-body text-center p-4">

                    <div class="stat-icon">
                        ⭐
                    </div>

                    <h2 class="fw-bold">
                        <?= $totalResenas ?>
                    </h2>

                    <h5 class="text-muted">
                        Reseñas
                    </h5>

                    <a
                        href="resenas.php"
                        class="btn btn-warning mt-2"
                    >
                        Ver reseñas
                    </a>

                </div>

            </div>

        </div>

    </div>

    <div class="content-card">

        <h3>
            🤖 Sistema de recomendación
        </h3>

        <p class="text-muted">

            La plataforma utilizará MongoDB para almacenar
            usuarios, libros, préstamos y reseñas, mientras
            Neo4j permitirá analizar relaciones y generar
            recomendaciones personalizadas.

        </p>

        <div class="row mt-4">

            <div class="col-md-4 mb-3">

                <div class="border rounded p-3 h-100">

                    <h5>MongoDB</h5>

                    <p class="mb-0">
                        Persistencia documental de usuarios,
                        libros, reseñas y préstamos.
                    </p>

                </div>

            </div>

            <div class="col-md-4 mb-3">

                <div class="border rounded p-3 h-100">

                    <h5>Neo4j</h5>

                    <p class="mb-0">
                        Relaciones entre usuarios, libros,
                        categorías y calificaciones.
                    </p>

                </div>

            </div>

            <div class="col-md-4 mb-3">

                <div class="border rounded p-3 h-100">

                    <h5>Recomendaciones</h5>

                    <p class="mb-0">
                        Sugerencias basadas en preferencias,
                        reseñas y usuarios con gustos similares.
                    </p>

                </div>

            </div>

        </div>

    </div>

</div>

</body>

</html>