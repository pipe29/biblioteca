<?php

session_start();

if (!isset($_SESSION["usuario"])) {
    header("Location: login.php");
    exit;
}

require "config/conexion_mongodb.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: usuarios.php");
    exit;
}

$nombre = trim($_POST["nombre"] ?? "");
$correo = strtolower(trim($_POST["correo"] ?? ""));
$password = $_POST["password"] ?? "";
$rol = trim($_POST["rol"] ?? "");
$estado = trim($_POST["estado"] ?? "");

if (
    $nombre === "" ||
    $correo === "" ||
    $password === "" ||
    $rol === "" ||
    $estado === ""
) {
    die("Todos los campos son obligatorios.");
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    die("El correo ingresado no es válido.");
}

if (strlen($password) < 6) {
    die("La contraseña debe tener al menos 6 caracteres.");
}

$rolesPermitidos = [
    "Administrador",
    "Usuario"
];

if (!in_array($rol, $rolesPermitidos, true)) {
    die("El rol seleccionado no es válido.");
}

$estadosPermitidos = [
    "Activo",
    "Inactivo"
];

if (!in_array($estado, $estadosPermitidos, true)) {
    die("El estado seleccionado no es válido.");
}

try {

    $existentes = mongo_find(
        "usuarios",
        [
            "correo" => $correo
        ],
        [
            "limit" => 1
        ]
    );

    if (!empty($existentes)) {
        die("Ya existe un usuario registrado con ese correo.");
    }

    $usuario = [
        "nombre" => $nombre,
        "correo" => $correo,

        "password" => password_hash(
            $password,
            PASSWORD_DEFAULT
        ),

        "rol" => $rol,
        "estado" => $estado,

        "fecha_creacion" => new MongoDB\BSON\UTCDateTime(),
        "fecha_actualizacion" => new MongoDB\BSON\UTCDateTime()
    ];

    mongo_insert(
        "usuarios",
        $usuario
    );

    header("Location: usuarios.php?mensaje=creado");
    exit;

} catch (Throwable $e) {

    error_log(
        "Error al guardar usuario: " .
        $e->getMessage()
    );

    die("No fue posible guardar el usuario.");
}
