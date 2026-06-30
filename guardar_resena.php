<?php

$archivo = "data/resenas.json";

$resenas = [];

if(file_exists($archivo)){

    $resenas = json_decode(
        file_get_contents($archivo),
        true
    );

}

$resenas[] = [

    "id" => time(),

    "usuario" => $_POST['usuario'],

    "libro" => $_POST['libro'],

    "calificacion" => $_POST['calificacion'],

    "comentario" => $_POST['comentario']

];

file_put_contents(

    $archivo,

    json_encode(
        $resenas,
        JSON_PRETTY_PRINT
    )

);

header("Location: resenas.php");

exit;