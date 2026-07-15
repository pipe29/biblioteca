<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Laudis\Neo4j\ClientBuilder;

/*
|--------------------------------------------------------------------------
| CONFIGURACIÓN
|--------------------------------------------------------------------------
|
| Cambia únicamente la contraseña por la que configuraste
| al instalar Neo4j.
|
*/

$neo4j = ClientBuilder::create()

    ->withDriver(
        'default',
        'bolt://neo4j:pipe296066@localhost:7687'
    )

    ->build();