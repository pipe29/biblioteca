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

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Agregar libro | Biblioteca Inteligente</title>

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
            background: linear-gradient(135deg, #2563eb, #4f46e5);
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
            display: none;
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

        .info-codigo {
            background: #eef2ff;
            border-left: 4px solid #4f46e5;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 20px;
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
                        📖 Agregar libro
                    </h2>

                    <p class="mb-0">
                        Registra toda la información bibliográfica del libro.
                    </p>

                </div>

                <div class="form-body">

                    <div class="info-codigo">

                        <strong>Código interno automático</strong>

                        <br>

                        El sistema generará un código como:

                        <code>LIB-000001</code>

                    </div>

                    <form
                        action="guardar_libro.php"
                        method="POST"
                        enctype="multipart/form-data"
                        autocomplete="off"
                    >

                        <div class="row g-4">

                            <div class="col-lg-8">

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
                                            placeholder="978-84-9838-149-8"
                                        >

                                        <div class="form-text">
                                            Campo opcional.
                                        </div>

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

                                            <option value="">
                                                Seleccione un idioma
                                            </option>

                                            <option value="Español">
                                                Español
                                            </option>

                                            <option value="Inglés">
                                                Inglés
                                            </option>

                                            <option value="Portugués">
                                                Portugués
                                            </option>

                                            <option value="Francés">
                                                Francés
                                            </option>

                                            <option value="Alemán">
                                                Alemán
                                            </option>

                                            <option value="Italiano">
                                                Italiano
                                            </option>

                                            <option value="Otro">
                                                Otro
                                            </option>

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

                                            <option value="">
                                                Seleccione una categoría
                                            </option>

                                            <option value="Fantasía">Fantasía</option>
                                            <option value="Ciencia ficción">Ciencia ficción</option>
                                            <option value="Romance">Romance</option>
                                            <option value="Terror">Terror</option>
                                            <option value="Misterio">Misterio</option>
                                            <option value="Historia">Historia</option>
                                            <option value="Biografía">Biografía</option>
                                            <option value="Tecnología">Tecnología</option>
                                            <option value="Educación">Educación</option>
                                            <option value="Literatura">Literatura</option>
                                            <option value="Infantil">Infantil</option>
                                            <option value="Juvenil">Juvenil</option>
                                            <option value="Otro">Otra categoría</option>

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

                                            <option value="Disponible">
                                                Disponible
                                            </option>

                                            <option value="No disponible">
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
                                        placeholder="Resumen o descripción del contenido..."
                                    ></textarea>

                                    <div class="form-text">
                                        Máximo 3000 caracteres.
                                    </div>

                                </div>

                                <div class="section-title mt-3">
                                    Portada
                                </div>

                                <div class="mb-4">

                                    <input
                                        type="file"
                                        id="imagen"
                                        name="imagen"
                                        class="form-control"
                                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                    >

                                    <div class="form-text">
                                        JPG, PNG o WEBP. Máximo 2 MB.
                                    </div>

                                </div>

                                <div class="d-flex gap-2">

                                    <button
                                        type="submit"
                                        class="btn btn-success"
                                    >
                                        Guardar libro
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

                                <div class="position-sticky" style="top: 20px;">

                                    <label class="form-label fw-semibold">
                                        Vista previa
                                    </label>

                                    <div
                                        id="previewVacia"
                                        class="preview-vacia"
                                    >
                                        📚
                                    </div>

                                    <img
                                        id="previewPortada"
                                        class="preview-portada"
                                        alt="Vista previa de la portada"
                                    >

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

            previewPortada.src = "";
            previewPortada.style.display = "none";
            previewVacia.style.display = "flex";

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

    const categoria = document.getElementById("categoria");
    const contenedorOtraCategoria = document.getElementById(
        "contenedorOtraCategoria"
    );
    const otraCategoria = document.getElementById("otra_categoria");

    categoria.addEventListener("change", function () {

        if (this.value === "Otro") {

            contenedorOtraCategoria.style.display = "block";
            otraCategoria.required = true;
            otraCategoria.focus();

        } else {

            contenedorOtraCategoria.style.display = "none";
            otraCategoria.required = false;
            otraCategoria.value = "";

        }

    });

</script>

</body>

</html>