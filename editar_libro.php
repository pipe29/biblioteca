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

$idTexto = trim($_GET["id"] ?? "");

if ($idTexto === "") {
    header("Location: libros.php");
    exit;
}

try {

    $id = new MongoDB\BSON\ObjectId($idTexto);

    $resultado = mongo_find(
        "libros",
        [
            "_id" => $id
        ],
        [
            "limit" => 1
        ]
    );

    if (empty($resultado)) {
        die("El libro solicitado no existe.");
    }

    $libro = $resultado[0];

} catch (Throwable $e) {
    die("El identificador del libro no es válido.");
}

$codigo = $libro->codigo ?? "Sin código";
$isbn = $libro->isbn ?? "";

$titulo = $libro->titulo ?? "";
$subtitulo = $libro->subtitulo ?? "";

$autor = $libro->autor ?? "";
$editorial = $libro->editorial ?? "";

$anioPublicacion = $libro->anio_publicacion ?? "";
$paginas = $libro->paginas ?? "";

$idiomaActual = $libro->idioma ?? "Español";
$edicion = $libro->edicion ?? "";

$categoriaActual = $libro->categoria ?? "";
$descripcion = $libro->descripcion ?? "";

$estadoActual = $libro->estado ?? "Disponible";
$imagenActual = $libro->imagen ?? "";

$categoriasBase = [
    "Fantasía",
    "Ciencia ficción",
    "Romance",
    "Terror",
    "Misterio",
    "Historia",
    "Biografía",
    "Tecnología",
    "Educación",
    "Literatura",
    "Infantil",
    "Juvenil"
];

if (
    $categoriaActual !== "" &&
    !in_array($categoriaActual, $categoriasBase, true)
) {
    $categoriasBase[] = $categoriaActual;
}

sort($categoriasBase);

$idiomas = [
    "Español",
    "Inglés",
    "Portugués",
    "Francés",
    "Alemán",
    "Italiano",
    "Otro"
];

function escapar($valor)
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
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

    <title>Editar libro | Biblioteca Inteligente</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background: #f4f6f9;
            min-height: 100vh;
        }

        .form-card {
            border: none;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 12px 30px rgba(0, 0, 0, .10);
        }

        .form-header {
            background: linear-gradient(
                135deg,
                #f59e0b,
                #d97706
            );
            color: white;
            padding: 25px;
        }

        .form-body {
            padding: 30px;
            background: white;
        }

        .section-title {
            font-size: 18px;
            font-weight: 700;
            color: #1f2937;
            padding-bottom: 8px;
            margin-bottom: 18px;
            border-bottom: 1px solid #e5e7eb;
        }

        .preview-portada {
            width: 100%;
            max-width: 230px;
            height: 330px;
            object-fit: cover;
            border-radius: 12px;
            border: 1px solid #dee2e6;
        }

        .preview-vacia {
            width: 100%;
            max-width: 230px;
            height: 330px;
            border-radius: 12px;
            background: #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 65px;
        }

        .codigo-box {
            background: #fff7ed;
            border-left: 4px solid #f59e0b;
            border-radius: 8px;
            padding: 12px;
        }

    </style>

</head>

<body>

<div class="container py-5">

    <div class="row justify-content-center">

        <div class="col-xl-10">

            <div class="card form-card">

                <div class="form-header">

                    <h2 class="mb-1">
                        ✏️ Editar libro
                    </h2>

                    <p class="mb-0">
                        Modifica la información bibliográfica del libro.
                    </p>

                </div>

                <div class="form-body">

                    <form
                        action="actualizar_libro.php"
                        method="POST"
                        enctype="multipart/form-data"
                        autocomplete="off"
                    >

                        <input
                            type="hidden"
                            name="id"
                            value="<?= escapar($idTexto) ?>"
                        >

                        <input
                            type="hidden"
                            name="imagen_actual"
                            value="<?= escapar($imagenActual) ?>"
                        >

                        <div class="row g-4">

                            <div class="col-lg-8">

                                <div class="codigo-box mb-4">

                                    <strong>Código interno</strong>

                                    <br>

                                    <span class="fs-5">
                                        <?= escapar($codigo) ?>
                                    </span>

                                </div>

                                <div class="section-title">
                                    Información principal
                                </div>

                                <div class="mb-3">

                                    <label
                                        for="titulo"
                                        class="form-label fw-semibold"
                                    >
                                        Título
                                    </label>

                                    <input
                                        type="text"
                                        id="titulo"
                                        name="titulo"
                                        class="form-control"
                                        maxlength="200"
                                        value="<?= escapar($titulo) ?>"
                                        required
                                        autofocus
                                    >

                                </div>

                                <div class="mb-3">

                                    <label
                                        for="subtitulo"
                                        class="form-label fw-semibold"
                                    >
                                        Subtítulo
                                    </label>

                                    <input
                                        type="text"
                                        id="subtitulo"
                                        name="subtitulo"
                                        class="form-control"
                                        maxlength="200"
                                        value="<?= escapar($subtitulo) ?>"
                                        placeholder="Opcional"
                                    >

                                </div>

                                <div class="row">

                                    <div class="col-md-6 mb-3">

                                        <label
                                            for="isbn"
                                            class="form-label fw-semibold"
                                        >
                                            ISBN
                                        </label>

                                        <input
                                            type="text"
                                            id="isbn"
                                            name="isbn"
                                            class="form-control"
                                            maxlength="20"
                                            value="<?= escapar($isbn) ?>"
                                            placeholder="ISBN-10 o ISBN-13"
                                        >

                                    </div>

                                    <div class="col-md-6 mb-3">

                                        <label
                                            for="autor"
                                            class="form-label fw-semibold"
                                        >
                                            Autor
                                        </label>

                                        <input
                                            type="text"
                                            id="autor"
                                            name="autor"
                                            class="form-control"
                                            maxlength="150"
                                            value="<?= escapar($autor) ?>"
                                            required
                                        >

                                    </div>

                                </div>

                                <div class="section-title mt-3">
                                    Datos editoriales
                                </div>

                                <div class="row">

                                    <div class="col-md-6 mb-3">

                                        <label
                                            for="editorial"
                                            class="form-label fw-semibold"
                                        >
                                            Editorial
                                        </label>

                                        <input
                                            type="text"
                                            id="editorial"
                                            name="editorial"
                                            class="form-control"
                                            maxlength="150"
                                            value="<?= escapar($editorial) ?>"
                                        >

                                    </div>

                                    <div class="col-md-3 mb-3">

                                        <label
                                            for="anio_publicacion"
                                            class="form-label fw-semibold"
                                        >
                                            Año
                                        </label>

                                        <input
                                            type="number"
                                            id="anio_publicacion"
                                            name="anio_publicacion"
                                            class="form-control"
                                            min="1000"
                                            max="<?= date("Y") ?>"
                                            value="<?= escapar($anioPublicacion) ?>"
                                        >

                                    </div>

                                    <div class="col-md-3 mb-3">

                                        <label
                                            for="paginas"
                                            class="form-label fw-semibold"
                                        >
                                            Páginas
                                        </label>

                                        <input
                                            type="number"
                                            id="paginas"
                                            name="paginas"
                                            class="form-control"
                                            min="1"
                                            max="50000"
                                            value="<?= escapar($paginas) ?>"
                                        >

                                    </div>

                                </div>

                                <div class="row">

                                    <div class="col-md-6 mb-3">

                                        <label
                                            for="idioma"
                                            class="form-label fw-semibold"
                                        >
                                            Idioma
                                        </label>

                                        <select
                                            id="idioma"
                                            name="idioma"
                                            class="form-select"
                                            required
                                        >

                                            <?php foreach ($idiomas as $idioma) { ?>

                                                <option
                                                    value="<?= escapar($idioma) ?>"
                                                    <?= $idiomaActual === $idioma ? "selected" : "" ?>
                                                >
                                                    <?= escapar($idioma) ?>
                                                </option>

                                            <?php } ?>

                                        </select>

                                    </div>

                                    <div class="col-md-6 mb-3">

                                        <label
                                            for="edicion"
                                            class="form-label fw-semibold"
                                        >
                                            Edición
                                        </label>

                                        <input
                                            type="text"
                                            id="edicion"
                                            name="edicion"
                                            class="form-control"
                                            maxlength="100"
                                            value="<?= escapar($edicion) ?>"
                                            placeholder="Ejemplo: Segunda edición"
                                        >

                                    </div>

                                </div>

                                <div class="section-title mt-3">
                                    Clasificación
                                </div>

                                <div class="row">

                                    <div class="col-md-6 mb-3">

                                        <label
                                            for="categoria"
                                            class="form-label fw-semibold"
                                        >
                                            Categoría
                                        </label>

                                        <select
                                            id="categoria"
                                            name="categoria"
                                            class="form-select"
                                            required
                                        >

                                            <?php foreach ($categoriasBase as $categoria) { ?>

                                                <option
                                                    value="<?= escapar($categoria) ?>"
                                                    <?= $categoriaActual === $categoria ? "selected" : "" ?>
                                                >
                                                    <?= escapar($categoria) ?>
                                                </option>

                                            <?php } ?>

                                            <option value="Otro">
                                                Otra categoría
                                            </option>

                                        </select>

                                    </div>

                                    <div class="col-md-6 mb-3">

                                        <label
                                            for="estado"
                                            class="form-label fw-semibold"
                                        >
                                            Estado
                                        </label>

                                        <select
                                            id="estado"
                                            name="estado"
                                            class="form-select"
                                            required
                                        >

                                            <option
                                                value="Disponible"
                                                <?= $estadoActual === "Disponible" ? "selected" : "" ?>
                                            >
                                                Disponible
                                            </option>

                                            <option
                                                value="Prestado"
                                                <?= $estadoActual === "Prestado" ? "selected" : "" ?>
                                            >
                                                Prestado
                                            </option>

                                            <option
                                                value="No disponible"
                                                <?= $estadoActual === "No disponible" ? "selected" : "" ?>
                                            >
                                                No disponible
                                            </option>

                                        </select>

                                    </div>

                                </div>

                                <div
                                    class="mb-3"
                                    id="contenedorOtraCategoria"
                                    style="display:none;"
                                >

                                    <label
                                        for="otra_categoria"
                                        class="form-label fw-semibold"
                                    >
                                        Nueva categoría
                                    </label>

                                    <input
                                        type="text"
                                        id="otra_categoria"
                                        name="otra_categoria"
                                        class="form-control"
                                        maxlength="100"
                                        placeholder="Ejemplo: Astronomía"
                                    >

                                </div>

                                <div class="section-title mt-3">
                                    Descripción
                                </div>

                                <div class="mb-4">

                                    <label
                                        for="descripcion"
                                        class="form-label fw-semibold"
                                    >
                                        Descripción del libro
                                    </label>

                                    <textarea
                                        id="descripcion"
                                        name="descripcion"
                                        class="form-control"
                                        rows="6"
                                        maxlength="3000"
                                    ><?= escapar($descripcion) ?></textarea>

                                </div>

                                <div class="section-title mt-3">
                                    Portada
                                </div>

                                <div class="mb-4">

                                    <label
                                        for="imagen"
                                        class="form-label fw-semibold"
                                    >
                                        Cambiar portada
                                    </label>

                                    <input
                                        type="file"
                                        id="imagen"
                                        name="imagen"
                                        class="form-control"
                                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                    >

                                    <div class="form-text">
                                        Déjalo vacío para conservar la portada actual.
                                        JPG, PNG o WEBP. Máximo 2 MB.
                                    </div>

                                </div>

                                <div class="d-flex gap-2">

                                    <button
                                        type="submit"
                                        class="btn btn-primary"
                                    >
                                        Actualizar libro
                                    </button>

                                    <a
                                        href="libros.php"
                                        class="btn btn-secondary"
                                    >
                                        Volver
                                    </a>

                                </div>

                            </div>

                            <div class="col-lg-4">

                                <div
                                    class="position-sticky"
                                    style="top:20px;"
                                >

                                    <label class="form-label fw-semibold">
                                        Portada actual
                                    </label>

                                    <?php if ($imagenActual !== "") { ?>

                                        <img
                                            id="previewPortada"
                                            src="<?= escapar($imagenActual) ?>"
                                            class="preview-portada"
                                            alt="Portada actual"
                                        >

                                        <div
                                            id="previewVacia"
                                            class="preview-vacia"
                                            style="display:none;"
                                        >
                                            📚
                                        </div>

                                    <?php } else { ?>

                                        <img
                                            id="previewPortada"
                                            class="preview-portada"
                                            alt="Vista previa"
                                            style="display:none;"
                                        >

                                        <div
                                            id="previewVacia"
                                            class="preview-vacia"
                                        >
                                            📚
                                        </div>

                                    <?php } ?>

                                </div>

                            </div>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>

<script>

    const campoImagen = document.getElementById("imagen");
    const previewPortada = document.getElementById("previewPortada");
    const previewVacia = document.getElementById("previewVacia");

    campoImagen.addEventListener("change", function () {

        const archivo = this.files[0];

        if (!archivo) {
            return;
        }

        const tiposPermitidos = [
            "image/jpeg",
            "image/png",
            "image/webp"
        ];

        if (!tiposPermitidos.includes(archivo.type)) {

            alert("Solo se permiten imágenes JPG, PNG o WEBP.");

            this.value = "";

            return;
        }

        if (archivo.size > 2 * 1024 * 1024) {

            alert("La imagen no puede superar los 2 MB.");

            this.value = "";

            return;
        }

        const lector = new FileReader();

        lector.onload = function (evento) {

            previewPortada.src = evento.target.result;
            previewPortada.style.display = "block";
            previewVacia.style.display = "none";

        };

        lector.readAsDataURL(archivo);

    });

    const campoCategoria = document.getElementById("categoria");

    const contenedorOtraCategoria = document.getElementById(
        "contenedorOtraCategoria"
    );

    const campoOtraCategoria = document.getElementById(
        "otra_categoria"
    );

    campoCategoria.addEventListener("change", function () {

        if (this.value === "Otro") {

            contenedorOtraCategoria.style.display = "block";
            campoOtraCategoria.required = true;
            campoOtraCategoria.focus();

            return;
        }

        contenedorOtraCategoria.style.display = "none";
        campoOtraCategoria.required = false;
        campoOtraCategoria.value = "";

    });

</script>

</body>

</html>