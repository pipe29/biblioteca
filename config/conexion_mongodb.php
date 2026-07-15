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

function mongo_siguiente_codigo_libro()
{
    global $mongo, $dbName;

    $comando = new MongoDB\Driver\Command([
        "findAndModify" => "contadores",

        "query" => [
            "_id" => "libros"
        ],

        "update" => [
            '$inc' => [
                "secuencia" => 1
            ]
        ],

        "upsert" => true,
        "new" => true
    ]);

    $resultado = $mongo
        ->executeCommand(
            $dbName,
            $comando
        )
        ->toArray();

    $secuencia = 1;

    if (
        isset($resultado[0]->value) &&
        isset($resultado[0]->value->secuencia)
    ) {
        $secuencia = (int) $resultado[0]->value->secuencia;
    }

    return "LIB-" . str_pad(
        (string) $secuencia,
        6,
        "0",
        STR_PAD_LEFT
    );
}