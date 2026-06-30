<?php

require "config/conexion_mongodb.php";

$documento = [
    "titulo" => $_POST['titulo'],
    "autor" => $_POST['autor'],
    "categoria" => $_POST['categoria'],
    "estado" => $_POST['estado'],
    "imagen" => $_POST['imagen'],
    "resenas" => [],
    "fecha_creacion" => new MongoDB\BSON\UTCDateTime()
];

mongo_insert("libros", $documento);

header("Location: libros.php");
exit;