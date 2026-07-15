<?php

session_start();

if (!isset($_SESSION["usuario"]["id"])) {
    die("Debes iniciar sesión como usuario.");
}

require "config/recomendador_neo4j.php";

$recomendaciones = neo4j_obtener_recomendaciones(
    $_SESSION["usuario"]["id"],
    10
);

echo "<pre>";
print_r($recomendaciones);
echo "</pre>";