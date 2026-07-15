<?php

session_start();

require "../config/conexion_mongodb.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../login.php");
    exit;
}

$correo = strtolower(trim($_POST["correo"] ?? ""));
$password = $_POST["password"] ?? "";

if ($correo === "" || $password === "") {
    header("Location: ../login.php?error=campos");
    exit;
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../login.php?error=credenciales");
    exit;
}

try {

    $resultados = mongo_find(
        "usuarios",
        [
            "correo" => $correo
        ],
        [
            "limit" => 1
        ]
    );

    if (empty($resultados)) {
        header("Location: ../login.php?error=credenciales");
        exit;
    }

    $usuario = $resultados[0];

    $hashGuardado = $usuario->password ?? "";

    if (
        $hashGuardado === "" ||
        !password_verify($password, $hashGuardado)
    ) {
        header("Location: ../login.php?error=credenciales");
        exit;
    }

    $estado = $usuario->estado ?? "Inactivo";

    if ($estado !== "Activo") {
        header("Location: ../login.php?error=inactivo");
        exit;
    }

    session_regenerate_id(true);

    $_SESSION["usuario"] = [
        "id" => (string) $usuario->_id,
        "nombre" => $usuario->nombre ?? "",
        "correo" => $usuario->correo ?? "",
        "rol" => $usuario->rol ?? "Usuario"
    ];

    if (($usuario->rol ?? "Usuario") === "Administrador") {
        header("Location: ../dashboard.php");
    } else {
        header("Location: ../catalogo.php");
    }

    exit;

} catch (Throwable $e) {

    error_log(
        "Error de login: " .
        $e->getMessage()
    );

    header("Location: ../login.php?error=sistema");
    exit;
}