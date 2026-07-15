<?php

require "config/conexion_mongodb.php";

$correo = "admin@biblioteca.cl";
$password = "Admin1234";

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
        die("El administrador ya existe.");
    }

    $administrador = [
        "nombre" => "Administrador",
        "correo" => $correo,
        "password" => password_hash(
            $password,
            PASSWORD_DEFAULT
        ),
        "rol" => "Administrador",
        "estado" => "Activo",
        "fecha_creacion" => new MongoDB\BSON\UTCDateTime(),
        "fecha_actualizacion" => new MongoDB\BSON\UTCDateTime()
    ];

    mongo_insert(
        "usuarios",
        $administrador
    );

    echo "<h2>Administrador creado correctamente</h2>";
    echo "<p>Correo: admin@biblioteca.cl</p>";
    echo "<p>Contraseña: Admin1234</p>";
    echo "<p>Ahora elimina el archivo crear_admin.php.</p>";

} catch (Throwable $e) {

    die(
        "Error al crear el administrador: " .
        $e->getMessage()
    );
}