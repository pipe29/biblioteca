<?php

require "config/conexion_mongodb.php";

$id = new MongoDB\BSON\ObjectId($_GET['id']);

mongo_delete("libros", ["_id" => $id]);

header("Location: libros.php");
exit;