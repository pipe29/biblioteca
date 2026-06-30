<?php

try {

    $mongo = new MongoDB\Driver\Manager("mongodb://127.0.0.1:27017");

    $dbName = "biblioteca";

} catch (Exception $e) {

    die("Error de conexión con MongoDB: " . $e->getMessage());

}

function mongo_find($coleccion, $filtro = [], $opciones = []){

    global $mongo, $dbName;

    $query = new MongoDB\Driver\Query($filtro, $opciones);

    return $mongo->executeQuery($dbName . "." . $coleccion, $query)->toArray();

}

function mongo_insert($coleccion, $documento){

    global $mongo, $dbName;

    $bulk = new MongoDB\Driver\BulkWrite;

    $bulk->insert($documento);

    return $mongo->executeBulkWrite($dbName . "." . $coleccion, $bulk);

}

function mongo_update($coleccion, $filtro, $datos){

    global $mongo, $dbName;

    $bulk = new MongoDB\Driver\BulkWrite;

    $bulk->update(
        $filtro,
        ['$set' => $datos],
        ['multi' => false, 'upsert' => false]
    );

    return $mongo->executeBulkWrite($dbName . "." . $coleccion, $bulk);

}

function mongo_delete($coleccion, $filtro){

    global $mongo, $dbName;

    $bulk = new MongoDB\Driver\BulkWrite;

    $bulk->delete(
        $filtro,
        ['limit' => 1]
    );

    return $mongo->executeBulkWrite($dbName . "." . $coleccion, $bulk);

}