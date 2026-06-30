<?php

require "config/conexion_mongodb.php";

try {

    $command = new MongoDB\Driver\Command(["ping" => 1]);

    $mongo->executeCommand("admin", $command);

    echo "Conexión exitosa con MongoDB";

} catch (Exception $e) {

    echo "Error: " . $e->getMessage();

}