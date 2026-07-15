<?php

session_start();

require "config/conexion_mongodb.php";

/*
|--------------------------------------------------------------------------
| VALIDAR MÉTODO
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: registro.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| RECIBIR DATOS
|--------------------------------------------------------------------------
*/

$nombre = trim($_POST["nombre"] ?? "");
$correo = trim($_POST["correo"] ?? "");
$telefono = trim($_POST["telefono"] ?? "");

$password = $_POST["password"] ?? "";
$confirmarPassword = $_POST["confirmar_password"] ?? "";

$terminos = isset($_POST["terminos"]);

/*
|--------------------------------------------------------------------------
| VALIDACIONES
|--------------------------------------------------------------------------
*/

if (
    $nombre === "" ||
    $correo === "" ||
    $password === "" ||
    $confirmarPassword === ""
) {

    header(
        "Location: registro.php?error=campos"
        . "&nombre=" . urlencode($nombre)
        . "&correo=" . urlencode($correo)
    );

    exit;
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {

    header(
        "Location: registro.php?error=correo"
        . "&nombre=" . urlencode($nombre)
        . "&correo=" . urlencode($correo)
    );

    exit;
}

if ($password !== $confirmarPassword) {

    header(
        "Location: registro.php?error=confirmacion"
        . "&nombre=" . urlencode($nombre)
        . "&correo=" . urlencode($correo)
    );

    exit;
}

if (
    strlen($password) < 8 ||
    !preg_match('/[A-Za-z]/', $password) ||
    !preg_match('/[0-9]/', $password)
) {

    header(
        "Location: registro.php?error=password"
        . "&nombre=" . urlencode($nombre)
        . "&correo=" . urlencode($correo)
    );

    exit;
}

if (!$terminos) {

    header(
        "Location: registro.php?error=terminos"
        . "&nombre=" . urlencode($nombre)
        . "&correo=" . urlencode($correo)
    );

    exit;
}

/*
|--------------------------------------------------------------------------
| GUARDAR
|--------------------------------------------------------------------------
*/

try {

    $correo = mb_strtolower(
        trim($correo),
        "UTF-8"
    );

    $usuarioExistente = mongo_find(
        "usuarios",
        [
            "correo" => $correo
        ],
        [
            "limit" => 1
        ]
    );

    if (!empty($usuarioExistente)) {

        header(
            "Location: registro.php?error=correo_existente"
            . "&nombre=" . urlencode($nombre)
            . "&correo=" . urlencode($correo)
        );

        exit;
    }

    $usuario = [

        "nombre" => $nombre,

        "correo" => $correo,

        "telefono" => $telefono,

        "password" => password_hash(
            $password,
            PASSWORD_DEFAULT
        ),

        "rol" => "Usuario",

        "estado" => "Activo",

        "fecha_creacion" => new MongoDB\BSON\UTCDateTime(),

        "fecha_actualizacion" => new MongoDB\BSON\UTCDateTime()

    ];

    mongo_insert(
        "usuarios",
        $usuario
    );

    header("Location: login.php?registro=ok");
    exit;

} catch (Throwable $e) {

    error_log(
        "Error registro usuario: " .
        $e->getMessage()
    );

    header(
        "Location: registro.php?error=sistema"
    );

    exit;
}