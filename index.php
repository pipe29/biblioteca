<?php

session_start();

$usuarioConectado = isset($_SESSION["usuario"]);
$rolUsuario = $_SESSION["usuario"]["rol"] ?? "";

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
        }

        .navbar {
            background: #111827;
        }

        .hero {
            min-height: 72vh;
            display: flex;
            align-items: center;
            color: white;
            background:
                linear-gradient(
                    135deg,
                    rgba(17, 24, 39, .95),
                    rgba(37, 99, 235, .88)
                ),
                url("https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=1800&q=80");
            background-size: cover;
            background-position: center;
        }

        .hero h1 {
            font-size: clamp(2.5rem, 6vw, 4.7rem);
            font-weight: 800;
        }

        .hero p {
            font-size: 1.2rem;
            max-width: 720px;
        }

        .search-box {
            background: white;
            border-radius: 18px;
            padding: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, .20);
        }

        .feature-card {
            border: none;
            border-radius: 16px;
            height: 100%;
            transition: .2s;
        }

        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 28px rgba(0, 0, 0, .12);
        }

        .feature-icon {
            font-size: 46px;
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
            data-bs-target="#menuPrincipal"
        >
            <span class="navbar-toggler-icon"></span>
        </button>

        <div
            class="collapse navbar-collapse"
            id="menuPrincipal"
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

                <?php if (!$usuarioConectado) { ?>

                    <li class="nav-item">

                        <a
                            class="nav-link"
                            href="registro.php"
                        >
                            Registrarse
                        </a>

                    </li>

                    <li class="nav-item ms-lg-2">

                        <a
                            class="btn btn-primary"
                            href="login.php"
                        >
                            Iniciar sesión
                        </a>

                    </li>

                <?php } ?>

                <?php if ($usuarioConectado) { ?>

                    <li class="nav-item ms-lg-2">

                        <a
                            class="btn btn-light"
                            href="<?= $rolUsuario === "Administrador"
                                ? "dashboard.php"
                                : "catalogo.php" ?>"
                        >
                            Ir a mi cuenta
                        </a>

                    </li>

                    <li class="nav-item ms-lg-2">

                        <a
                            class="btn btn-outline-light"
                            href="logout.php"
                        >
                            Cerrar sesión
                        </a>

                    </li>

                <?php } ?>

            </ul>

        </div>

    </div>

</nav>

<section class="hero">

    <div class="container">

        <div class="row align-items-center">

            <div class="col-lg-8">

                <span class="badge bg-warning text-dark mb-3">
                    MongoDB + Neo4j
                </span>

                <h1>
                    Descubre tu próxima lectura
                </h1>

                <p class="mt-3 mb-4">
                    Explora el catálogo, solicita libros, publica reseñas
                    y recibe recomendaciones personalizadas según tus
                    preferencias y lecturas.
                </p>

                <div class="search-box">

                    <form
                        action="catalogo.php"
                        method="GET"
                    >

                        <div class="input-group input-group-lg">

                            <input
                                type="text"
                                name="buscar"
                                class="form-control"
                                placeholder="Buscar por título, autor, ISBN o categoría"
                            >

                            <button
                                class="btn btn-primary"
                                type="submit"
                            >
                                Buscar libros
                            </button>

                        </div>

                    </form>

                </div>

                <div class="mt-4 d-flex flex-wrap gap-2">

                    <a
                        href="catalogo.php"
                        class="btn btn-light btn-lg"
                    >
                        Explorar catálogo
                    </a>

                    <?php if (!$usuarioConectado) { ?>

                        <a
                            href="registro.php"
                            class="btn btn-outline-light btn-lg"
                        >
                            Crear cuenta
                        </a>

                    <?php } ?>

                </div>

            </div>

        </div>

    </div>

</section>

<section class="py-5">

    <div class="container">

        <div class="text-center mb-5">

            <h2 class="fw-bold">
                Una biblioteca pensada para cada lector
            </h2>

            <p class="text-muted">
                Gestiona tus lecturas y encuentra nuevos libros
                mediante recomendaciones inteligentes.
            </p>

        </div>

        <div class="row g-4">

            <div class="col-md-4">

                <div class="card feature-card shadow-sm">

                    <div class="card-body p-4">

                        <div class="feature-icon mb-3">
                            🔎
                        </div>

                        <h4>
                            Catálogo completo
                        </h4>

                        <p class="text-muted mb-0">
                            Busca libros por título, autor, categoría,
                            ISBN, idioma o editorial.
                        </p>

                    </div>

                </div>

            </div>

            <div class="col-md-4">

                <div class="card feature-card shadow-sm">

                    <div class="card-body p-4">

                        <div class="feature-icon mb-3">
                            📦
                        </div>

                        <h4>
                            Préstamos en línea
                        </h4>

                        <p class="text-muted mb-0">
                            Solicita libros disponibles y consulta
                            el estado de tus préstamos.
                        </p>

                    </div>

                </div>

            </div>

            <div class="col-md-4">

                <div class="card feature-card shadow-sm">

                    <div class="card-body p-4">

                        <div class="feature-icon mb-3">
                            🤖
                        </div>

                        <h4>
                            Recomendaciones inteligentes
                        </h4>

                        <p class="text-muted mb-0">
                            Neo4j analiza tus calificaciones, categorías
                            favoritas y usuarios con gustos similares.
                        </p>

                    </div>

                </div>

            </div>

        </div>

    </div>

</section>

<footer class="py-4">

    <div class="container text-center">

        <p class="mb-1">
            Biblioteca Inteligente
        </p>

        <small>
            Proyecto académico con MongoDB y Neo4j · <?= date("Y") ?>
        </small>

    </div>

</footer>

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>

</body>

</html>