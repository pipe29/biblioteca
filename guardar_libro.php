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

/*
|--------------------------------------------------------------------------
| FUNCIONES DE NORMALIZACIÓN
|--------------------------------------------------------------------------
*/

function normalizarTexto($texto)
{
    $texto = trim((string) $texto);
    $texto = mb_strtolower($texto, "UTF-8");

    $texto = strtr($texto, [
        "á" => "a",
        "é" => "e",
        "í" => "i",
        "ó" => "o",
        "ú" => "u",
        "ü" => "u",
        "ñ" => "n"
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

function normalizarAutor($texto)
{
    return str_replace(
        ' ',
        '',
        normalizarTexto($texto)
    );
}

/*
|--------------------------------------------------------------------------
| FUNCIONES ISBN
|--------------------------------------------------------------------------
*/

function limpiarIsbn($isbn)
{
    $isbn = strtoupper(trim((string) $isbn));

    return preg_replace(
        '/[^0-9X]/',
        '',
        $isbn
    );
}

function isbn10Valido($isbn)
{
    if (!preg_match('/^[0-9]{9}[0-9X]$/', $isbn)) {
        return false;
    }

    $suma = 0;

    for ($i = 0; $i < 10; $i++) {

        $valor = $isbn[$i] === "X"
            ? 10
            : (int) $isbn[$i];

        $suma += $valor * (10 - $i);
    }

    return $suma % 11 === 0;
}

function isbn13Valido($isbn)
{
    if (!preg_match('/^[0-9]{13}$/', $isbn)) {
        return false;
    }

    $suma = 0;

    for ($i = 0; $i < 12; $i++) {

        $numero = (int) $isbn[$i];

        $suma += $numero * (
            $i % 2 === 0 ? 1 : 3
        );
    }

    $digitoCalculado = (
        10 - ($suma % 10)
    ) % 10;

    return $digitoCalculado === (int) $isbn[12];
}

function isbnValido($isbn)
{
    if ($isbn === "") {
        return true;
    }

    if (strlen($isbn) === 10) {
        return isbn10Valido($isbn);
    }

    if (strlen($isbn) === 13) {
        return isbn13Valido($isbn);
    }

    return false;
}

/*
|--------------------------------------------------------------------------
| VALIDAR MÉTODO
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: agregar_libro.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| RECIBIR DATOS
|--------------------------------------------------------------------------
*/

$titulo = trim($_POST["titulo"] ?? "");
$subtitulo = trim($_POST["subtitulo"] ?? "");

$isbnIngresado = trim($_POST["isbn"] ?? "");
$isbn = limpiarIsbn($isbnIngresado);

$autor = trim($_POST["autor"] ?? "");
$editorial = trim($_POST["editorial"] ?? "");

$anioPublicacion = trim($_POST["anio_publicacion"] ?? "");
$paginas = trim($_POST["paginas"] ?? "");

$idioma = trim($_POST["idioma"] ?? "");
$edicion = trim($_POST["edicion"] ?? "");

$categoria = trim($_POST["categoria"] ?? "");
$otraCategoria = trim($_POST["otra_categoria"] ?? "");

if ($categoria === "Otro") {
    $categoria = $otraCategoria;
}

$descripcion = trim($_POST["descripcion"] ?? "");
$estado = trim($_POST["estado"] ?? "");

/*
|--------------------------------------------------------------------------
| VALIDACIONES GENERALES
|--------------------------------------------------------------------------
*/

if (
    $titulo === "" ||
    $autor === "" ||
    $categoria === "" ||
    $idioma === "" ||
    $estado === ""
) {
    die("Todos los campos obligatorios deben estar completos.");
}

if (mb_strlen($titulo, "UTF-8") > 200) {
    die("El título no puede superar los 200 caracteres.");
}

if (mb_strlen($subtitulo, "UTF-8") > 200) {
    die("El subtítulo no puede superar los 200 caracteres.");
}

if (mb_strlen($autor, "UTF-8") > 150) {
    die("El autor no puede superar los 150 caracteres.");
}

if (mb_strlen($editorial, "UTF-8") > 150) {
    die("La editorial no puede superar los 150 caracteres.");
}

if (mb_strlen($categoria, "UTF-8") > 100) {
    die("La categoría no puede superar los 100 caracteres.");
}

if (mb_strlen($idioma, "UTF-8") > 50) {
    die("El idioma no es válido.");
}

if (mb_strlen($edicion, "UTF-8") > 100) {
    die("La edición no puede superar los 100 caracteres.");
}

if (mb_strlen($descripcion, "UTF-8") > 3000) {
    die("La descripción no puede superar los 3000 caracteres.");
}

if (!isbnValido($isbn)) {
    die("El ISBN ingresado no es válido.");
}

$anioActual = (int) date("Y");

if ($anioPublicacion !== "") {

    if (!ctype_digit($anioPublicacion)) {
        die("El año de publicación debe ser numérico.");
    }

    $anioPublicacion = (int) $anioPublicacion;

    if (
        $anioPublicacion < 1000 ||
        $anioPublicacion > $anioActual
    ) {
        die("El año de publicación no es válido.");
    }

} else {
    $anioPublicacion = null;
}

if ($paginas !== "") {

    if (!ctype_digit($paginas)) {
        die("El número de páginas debe ser numérico.");
    }

    $paginas = (int) $paginas;

    if ($paginas < 1 || $paginas > 50000) {
        die("El número de páginas no es válido.");
    }

} else {
    $paginas = null;
}

$idiomasPermitidos = [
    "Español",
    "Inglés",
    "Portugués",
    "Francés",
    "Alemán",
    "Italiano",
    "Otro"
];

if (!in_array($idioma, $idiomasPermitidos, true)) {
    die("El idioma seleccionado no es válido.");
}

$estadosPermitidos = [
    "Disponible",
    "Prestado",
    "No disponible"
];

if (!in_array($estado, $estadosPermitidos, true)) {
    die("El estado seleccionado no es válido.");
}

/*
|--------------------------------------------------------------------------
| SUBIDA DE PORTADA
|--------------------------------------------------------------------------
*/

$imagenRuta = "";

if (
    isset($_FILES["imagen"]) &&
    $_FILES["imagen"]["error"] !== UPLOAD_ERR_NO_FILE
) {

    if ($_FILES["imagen"]["error"] !== UPLOAD_ERR_OK) {
        die("Ocurrió un error al subir la imagen.");
    }

    $tamanoMaximo = 2 * 1024 * 1024;

    if ($_FILES["imagen"]["size"] > $tamanoMaximo) {
        die("La imagen no puede superar los 2 MB.");
    }

    $archivoTemporal = $_FILES["imagen"]["tmp_name"];

    if (!is_uploaded_file($archivoTemporal)) {
        die("El archivo recibido no es válido.");
    }

    $tipoMime = mime_content_type($archivoTemporal);

    $tiposPermitidos = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp"
    ];

    if (!isset($tiposPermitidos[$tipoMime])) {
        die("Solo se permiten imágenes JPG, PNG o WEBP.");
    }

    $extension = $tiposPermitidos[$tipoMime];

    $carpetaDestino = __DIR__ . "/uploads/libros/";

    if (!is_dir($carpetaDestino)) {

        if (!mkdir($carpetaDestino, 0775, true)) {
            die("No fue posible crear la carpeta de portadas.");
        }
    }

    $nombreArchivo = uniqid(
        "libro_",
        true
    ) . "." . $extension;

    $rutaFisica = $carpetaDestino . $nombreArchivo;

    if (!move_uploaded_file($archivoTemporal, $rutaFisica)) {
        die("No fue posible guardar la portada.");
    }

    $imagenRuta = "uploads/libros/" . $nombreArchivo;
}

/*
|--------------------------------------------------------------------------
| GUARDAR EN MONGODB
|--------------------------------------------------------------------------
*/

try {

    if ($isbn !== "") {

        $libroConMismoIsbn = mongo_find(
            "libros",
            [
                "isbn" => $isbn
            ],
            [
                "limit" => 1
            ]
        );

        if (!empty($libroConMismoIsbn)) {

            if (
                $imagenRuta !== "" &&
                file_exists(__DIR__ . "/" . $imagenRuta)
            ) {
                unlink(__DIR__ . "/" . $imagenRuta);
            }

            die("Ya existe un libro registrado con ese ISBN.");
        }
    }

    $codigo = mongo_siguiente_codigo_libro();

    $documento = [
        "codigo" => $codigo,
        "isbn" => $isbn,

        "titulo" => $titulo,
        "titulo_normalizado" => normalizarTexto($titulo),

        "subtitulo" => $subtitulo,
        "subtitulo_normalizado" => normalizarTexto($subtitulo),

        "autor" => $autor,
        "autor_normalizado" => normalizarAutor($autor),

        "editorial" => $editorial,
        "editorial_normalizada" => normalizarTexto($editorial),

        "anio_publicacion" => $anioPublicacion,
        "paginas" => $paginas,

        "idioma" => $idioma,
        "idioma_normalizado" => normalizarTexto($idioma),

        "edicion" => $edicion,

        "categoria" => $categoria,
        "categoria_normalizada" => normalizarTexto($categoria),

        "descripcion" => $descripcion,

        "estado" => $estado,
        "imagen" => $imagenRuta,

        "resenas" => [],

        "fecha_creacion" => new MongoDB\BSON\UTCDateTime(),
        "fecha_actualizacion" => new MongoDB\BSON\UTCDateTime()
    ];

    mongo_insert(
        "libros",
        $documento
    );

    header("Location: libros.php?mensaje=creado");
    exit;

} catch (Throwable $e) {

    if (
        $imagenRuta !== "" &&
        file_exists(__DIR__ . "/" . $imagenRuta)
    ) {
        unlink(__DIR__ . "/" . $imagenRuta);
    }

    error_log(
        "Error al guardar libro: " .
        $e->getMessage()
    );

    die(
        "No fue posible guardar el libro. " .
        "Revisa la conexión con MongoDB."
    );
}