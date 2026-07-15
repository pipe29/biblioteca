<?php

require_once __DIR__ . "/conexion_mongodb.php";

function actualizarPrestamosAtrasados()
{
    try {

        $ahora = new MongoDB\BSON\UTCDateTime();

        $prestamosVencidos = mongo_find(
            "prestamos",
            [
                "estado" => "Prestado",
                "fecha_limite" => [
                    '$lt' => $ahora
                ]
            ]
        );

        $totalActualizados = 0;

        foreach ($prestamosVencidos as $prestamo) {

            if (!isset($prestamo->_id)) {
                continue;
            }

            mongo_update(
                "prestamos",
                [
                    "_id" => $prestamo->_id,
                    "estado" => "Prestado"
                ],
                [
                    "estado" => "Atrasado",
                    "fecha_marcado_atrasado" =>
                        new MongoDB\BSON\UTCDateTime(),
                    "fecha_actualizacion" =>
                        new MongoDB\BSON\UTCDateTime()
                ]
            );

            $totalActualizados++;
        }

        return $totalActualizados;

    } catch (Throwable $e) {

        error_log(
            "Error actualizando préstamos atrasados: " .
            $e->getMessage()
        );

        return 0;
    }
}