<?php

$archivo = "data/usuarios.json";

$usuarios = [];

if(file_exists($archivo)){

    $usuarios = json_decode(
        file_get_contents($archivo),
        true
    );

}

$usuarios[] = [

    "id" => time(),

    "nombre" => $_POST['nombre'],

    "correo" => $_POST['correo'],

    "estado" => $_POST['estado']

];

file_put_contents(

    $archivo,

    json_encode(
        $usuarios,
        JSON_PRETTY_PRINT
    )

);

header("Location: usuarios.php");

exit;