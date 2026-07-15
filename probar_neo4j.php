<?php

error_reporting(E_ALL);
ini_set("display_errors", "1");

require "config/conexion_neo4j.php";

try {

    $resultado = $neo4j->run(
        "RETURN 'Neo4j conectado correctamente' AS mensaje"
    );

    echo "<h2>";
    echo htmlspecialchars(
        (string) $resultado->first()->get("mensaje"),
        ENT_QUOTES,
        "UTF-8"
    );
    echo "</h2>";

} catch (Throwable $e) {

    echo "<h2>Error al conectar con Neo4j</h2>";

    echo "<pre>";
    echo htmlspecialchars(
        $e->getMessage(),
        ENT_QUOTES,
        "UTF-8"
    );
    echo "</pre>";
}