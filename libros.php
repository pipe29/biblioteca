<?php

error_reporting(E_ALL);
ini_set('display_errors', '1');

session_start();

if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}

require 'config/conexion_mongodb.php';

$rolUsuario = $_SESSION['usuario']['rol'] ?? 'Usuario';

$buscar = trim($_GET['buscar'] ?? '');
$categoriaSeleccionada = trim($_GET['categoria'] ?? '');
$estadoSeleccionado = trim($_GET['estado'] ?? '');

$libros = [];
$categorias = [];
$error = '';
$filtro = [];

/*
|--------------------------------------------------------------------------
| FUNCIONES
|--------------------------------------------------------------------------
*/

function normalizarTextoBusqueda($texto)
{
    $texto = trim((string) $texto);
    $texto = mb_strtolower($texto, 'UTF-8');

    $texto = strtr($texto, [
        'á' => 'a',
        'é' => 'e',
        'í' => 'i',
        'ó' => 'o',
        'ú' => 'u',
        'ü' => 'u',
        'ñ' => 'n'
    ]);

    $texto = preg_replace(
        '/[^\p{L}\p{N}\s]/u',
        '',
        $texto
    );

    $texto = preg_replace(
        '/\s+/',
        ' ',
        $texto
    );

    return trim($texto);
}

function normalizarAutorBusqueda($texto)
{
    return str_replace(
        ' ',
        '',
        normalizarTextoBusqueda($texto)
    );
}

function escapar($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

function claseEstadoLibro($estado)
{
    if ($estado === 'Disponible') {
        return 'bg-success';
    }

    if ($estado === 'Prestado') {
        return 'bg-warning text-dark';
    }

    return 'bg-danger';
}

function iconoEstadoLibro($estado)
{
    if ($estado === 'Disponible') {
        return '🟢';
    }

    if ($estado === 'Prestado') {
        return '🟡';
    }

    return '🔴';
}

function resumenTexto($texto, $limite = 120)
{
    $texto = trim((string) $texto);

    if ($texto === '') {
        return '';
    }

    return mb_strimwidth(
        $texto,
        0,
        $limite,
        '...',
        'UTF-8'
    );
}

/*
|--------------------------------------------------------------------------
| CONSTRUIR FILTRO
|--------------------------------------------------------------------------
*/

if ($buscar !== '') {

    $buscarTexto = normalizarTextoBusqueda($buscar);
    $buscarAutor = normalizarAutorBusqueda($buscar);

    $filtro['$or'] = [
        [
            'titulo_normalizado' => [
                '$regex' => preg_quote($buscarTexto, '/'),
                '$options' => 'i'
            ]
        ],
        [
            'subtitulo_normalizado' => [
                '$regex' => preg_quote($buscarTexto, '/'),
                '$options' => 'i'
            ]
        ],
        [
            'autor_normalizado' => [
                '$regex' => preg_quote($buscarAutor, '/'),
                '$options' => 'i'
            ]
        ],
        [
            'editorial_normalizada' => [
                '$regex' => preg_quote($buscarTexto, '/'),
                '$options' => 'i'
            ]
        ],
        [
            'titulo' => [
                '$regex' => preg_quote($buscar, '/'),
                '$options' => 'i'
            ]
        ],
        [
            'autor' => [
                '$regex' => preg_quote($buscar, '/'),
                '$options' => 'i'
            ]
        ],
        [
            'isbn' => [
                '$regex' => preg_quote($buscar, '/'),
                '$options' => 'i'
            ]
        ],
        [
            'codigo' => [
                '$regex' => preg_quote($buscar, '/'),
                '$options' => 'i'
            ]
        ]
    ];
}

if ($categoriaSeleccionada !== '') {
    $filtro['categoria_normalizada'] =
        normalizarTextoBusqueda($categoriaSeleccionada);
}

if ($estadoSeleccionado !== '') {
    $filtro['estado'] = $estadoSeleccionado;
}

/*
|--------------------------------------------------------------------------
| CARGAR LIBROS Y CATEGORÍAS
|--------------------------------------------------------------------------
*/

try {

    $libros = mongo_find(
        'libros',
        $filtro,
        [
            'sort' => [
                'fecha_creacion' => -1
            ]
        ]
    );

    $todosLosLibros = mongo_find('libros');

    $categoriasUnicas = [];

    foreach ($todosLosLibros as $libroCategoria) {

        $nombreCategoria = isset($libroCategoria->categoria)
            ? trim((string) $libroCategoria->categoria)
            : '';

        $categoriaNormalizada = isset(
            $libroCategoria->categoria_normalizada
        )
            ? trim((string) $libroCategoria->categoria_normalizada)
            : normalizarTextoBusqueda($nombreCategoria);

        if (
            $nombreCategoria !== '' &&
            $categoriaNormalizada !== ''
        ) {
            $categoriasUnicas[$categoriaNormalizada] =
                $nombreCategoria;
        }
    }

    $categorias = array_values($categoriasUnicas);

    sort(
        $categorias,
        SORT_NATURAL | SORT_FLAG_CASE
    );

} catch (Throwable $e) {

    $error = 'No fue posible cargar los libros.';

    error_log(
        'Error en libros.php: ' .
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

    <title>Libros | Biblioteca Inteligente</title>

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
                #2563eb,
                #4f46e5
            );
            color: white;
            border-radius: 18px;
            padding: 25px;
            box-shadow: 0 10px 25px rgba(37, 99, 235, .18);
        }

        .filtros {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 18px rgba(0, 0, 0, .07);
        }

        .card-libro {
            border: 0;
            border-radius: 16px;
            overflow: hidden;
            height: 100%;
            transition: transform .2s, box-shadow .2s;
        }

        .card-libro:hover {
            transform: translateY(-5px);
            box-shadow: 0 14px 28px rgba(0, 0, 0, .15);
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
            background: #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 70px;
        }

        .titulo-libro {
            min-height: 48px;
            font-weight: 700;
        }

        .subtitulo-libro {
            min-height: 24px;
        }

        .datos-libro {
            font-size: 14px;
        }

        .descripcion-libro {
            min-height: 55px;
        }

        .codigo-libro {
            font-family: monospace;
            background: #eef2ff;
            color: #3730a3;
            border-radius: 6px;
            padding: 3px 7px;
            display: inline-block;
        }

        .botones-libro {
            margin-top: auto;
        }

    </style>

</head>

<body>

<div class="container py-5">

    <div class="encabezado mb-4">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

            <div>

                <h1 class="mb-1">
                    📖 Biblioteca de libros
                </h1>

                <p class="mb-0">
                    Consulta y administra el catálogo bibliográfico.
                </p>

            </div>

            <div class="d-flex gap-2">

                <a
                    href="dashboard.php"
                    class="btn btn-light"
                >
                    Volver al panel
                </a>

                <?php if ($rolUsuario === 'Administrador') { ?>

                    <a
                        href="agregar_libro.php"
                        class="btn btn-success"
                    >
                        Agregar libro
                    </a>

                <?php } ?>

            </div>

        </div>

    </div>

    <?php if (
        isset($_GET['mensaje']) &&
        $_GET['mensaje'] === 'creado'
    ) { ?>

        <div class="alert alert-success">
            Libro agregado correctamente.
        </div>

    <?php } ?>

    <?php if (
        isset($_GET['mensaje']) &&
        $_GET['mensaje'] === 'actualizado'
    ) { ?>

        <div class="alert alert-success">
            Libro actualizado correctamente.
        </div>

    <?php } ?>

    <?php if (
        isset($_GET['mensaje']) &&
        $_GET['mensaje'] === 'eliminado'
    ) { ?>

        <div class="alert alert-success">
            Libro eliminado correctamente.
        </div>

    <?php } ?>

    <?php if ($error !== '') { ?>

        <div class="alert alert-danger">
            <?php echo escapar($error); ?>
        </div>

    <?php } ?>

    <form
        method="GET"
        action="libros.php"
        class="filtros mb-4"
    >

        <div class="row g-3">

            <div class="col-md-5">

                <label
                    for="buscar"
                    class="form-label"
                >
                    Buscar libro
                </label>

                <input
                    type="text"
                    id="buscar"
                    name="buscar"
                    class="form-control"
                    placeholder="Título, autor, ISBN, código o editorial"
                    value="<?php echo escapar($buscar); ?>"
                >

            </div>

            <div class="col-md-3">

                <label
                    for="categoria"
                    class="form-label"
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
                            value="<?php echo escapar($categoria); ?>"
                            <?php
                            echo $categoriaSeleccionada === $categoria
                                ? 'selected'
                                : '';
                            ?>
                        >
                            <?php echo escapar($categoria); ?>
                        </option>

                    <?php } ?>

                </select>

            </div>

            <div class="col-md-2">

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

                    <option
                        value="Disponible"
                        <?php
                        echo $estadoSeleccionado === 'Disponible'
                            ? 'selected'
                            : '';
                        ?>
                    >
                        Disponible
                    </option>

                    <option
                        value="Prestado"
                        <?php
                        echo $estadoSeleccionado === 'Prestado'
                            ? 'selected'
                            : '';
                        ?>
                    >
                        Prestado
                    </option>

                    <option
                        value="No disponible"
                        <?php
                        echo $estadoSeleccionado === 'No disponible'
                            ? 'selected'
                            : '';
                        ?>
                    >
                        No disponible
                    </option>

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
                    href="libros.php"
                    class="btn btn-outline-secondary"
                >
                    Limpiar
                </a>

            </div>

        </div>

    </form>

    <div class="row g-4">

        <?php if (count($libros) === 0) { ?>

            <div class="col-12">

                <div class="alert alert-info text-center">
                    No se encontraron libros.
                </div>

            </div>

        <?php } ?>

        <?php foreach ($libros as $libro) { ?>

            <?php

            $id = isset($libro->_id)
                ? (string) $libro->_id
                : '';

            $codigo = isset($libro->codigo)
                ? trim((string) $libro->codigo)
                : 'Sin código';

            $isbn = isset($libro->isbn)
                ? trim((string) $libro->isbn)
                : '';

            $titulo = isset($libro->titulo)
                ? trim((string) $libro->titulo)
                : 'Sin título';

            $subtitulo = isset($libro->subtitulo)
                ? trim((string) $libro->subtitulo)
                : '';

            $autor = isset($libro->autor)
                ? trim((string) $libro->autor)
                : 'Autor desconocido';

            $editorial = isset($libro->editorial)
                ? trim((string) $libro->editorial)
                : '';

            $anio = isset($libro->anio_publicacion)
                ? (string) $libro->anio_publicacion
                : '';

            $paginas = isset($libro->paginas)
                ? (string) $libro->paginas
                : '';

            $idioma = isset($libro->idioma)
                ? trim((string) $libro->idioma)
                : '';

            $categoriaLibro = isset($libro->categoria)
                ? trim((string) $libro->categoria)
                : 'Sin categoría';

            $descripcion = isset($libro->descripcion)
                ? trim((string) $libro->descripcion)
                : '';

            $estadoLibro = isset($libro->estado)
                ? trim((string) $libro->estado)
                : 'No disponible';

            $imagen = isset($libro->imagen)
                ? trim((string) $libro->imagen)
                : '';

            ?>

            <div class="col-sm-6 col-md-4 col-lg-3">

                <div class="card card-libro shadow-sm">

                    <?php if ($imagen !== '') { ?>

                        <img
                            src="<?php echo escapar($imagen); ?>"
                            class="card-img-top portada"
                            alt="Portada de <?php echo escapar($titulo); ?>"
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
                            <?php echo escapar($titulo); ?>
                        </h5>

                        <?php if ($subtitulo !== '') { ?>

                            <p class="subtitulo-libro text-muted mb-2">
                                <?php echo escapar($subtitulo); ?>
                            </p>

                        <?php } ?>

                        <div class="datos-libro mb-2">

                            <p class="mb-1">
                                <strong>Código:</strong>
                                <span class="codigo-libro">
                                    <?php echo escapar($codigo); ?>
                                </span>
                            </p>

                            <?php if ($isbn !== '') { ?>

                                <p class="mb-1">
                                    <strong>ISBN:</strong>
                                    <?php echo escapar($isbn); ?>
                                </p>

                            <?php } ?>

                            <p class="mb-1">
                                <strong>Autor:</strong>
                                <?php echo escapar($autor); ?>
                            </p>

                            <?php if ($editorial !== '') { ?>

                                <p class="mb-1">
                                    <strong>Editorial:</strong>
                                    <?php echo escapar($editorial); ?>
                                </p>

                            <?php } ?>

                            <?php if ($anio !== '') { ?>

                                <p class="mb-1">
                                    <strong>Año:</strong>
                                    <?php echo escapar($anio); ?>
                                </p>

                            <?php } ?>

                            <?php if ($paginas !== '') { ?>

                                <p class="mb-1">
                                    <strong>Páginas:</strong>
                                    <?php echo escapar($paginas); ?>
                                </p>

                            <?php } ?>

                            <?php if ($idioma !== '') { ?>

                                <p class="mb-1">
                                    <strong>Idioma:</strong>
                                    <?php echo escapar($idioma); ?>
                                </p>

                            <?php } ?>

                            <p class="mb-1">
                                <strong>Categoría:</strong>
                                <?php echo escapar($categoriaLibro); ?>
                            </p>

                        </div>

                        <?php if ($descripcion !== '') { ?>

                            <p class="descripcion-libro small text-muted">
                                <?php
                                echo escapar(
                                    resumenTexto(
                                        $descripcion,
                                        120
                                    )
                                );
                                ?>
                            </p>

                        <?php } ?>

                        <p>

                            <span
                                class="badge <?php echo escapar(claseEstadoLibro($estadoLibro)); ?>"
                            >
                                <?php echo iconoEstadoLibro($estadoLibro); ?>
                                <?php echo escapar($estadoLibro); ?>
                            </span>

                        </p>

                        <div class="botones-libro">

                            <?php if ($rolUsuario === 'Administrador') { ?>

                                <a
                                    href="editar_libro.php?id=<?php echo urlencode($id); ?>"
                                    class="btn btn-warning btn-sm"
                                >
                                    Editar
                                </a>

                                <a
                                    href="eliminar_libro.php?id=<?php echo urlencode($id); ?>"
                                    class="btn btn-danger btn-sm"
                                    onclick="return confirm('¿Seguro que deseas eliminar este libro?');"
                                >
                                    Eliminar
                                </a>

                            <?php } ?>

                            <?php if (
                                $rolUsuario !== 'Administrador' &&
                                $estadoLibro === 'Disponible'
                            ) { ?>

                                <a
                                    href="solicitar_prestamo.php?id=<?php echo urlencode($id); ?>"
                                    class="btn btn-primary btn-sm"
                                >
                                    Solicitar préstamo
                                </a>

                            <?php } ?>

                            <?php if (
                                $rolUsuario !== 'Administrador' &&
                                $estadoLibro !== 'Disponible'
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

</div>

</body>

</html>