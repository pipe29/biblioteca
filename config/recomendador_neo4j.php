<?php

require_once __DIR__ . "/funciones_neo4j.php";

/*
|--------------------------------------------------------------------------
| CONVERTIR LISTAS DE NEO4J A ARRAYS DE PHP
|--------------------------------------------------------------------------
*/

function convertirListaNeo4j($valor)
{
    if ($valor === null) {
        return [];
    }

    if (is_array($valor)) {
        return array_values(
            array_filter(
                array_map(
                    function ($elemento) {
                        return trim((string) $elemento);
                    },
                    $valor
                )
            )
        );
    }

    if ($valor instanceof Traversable) {

        $resultado = [];

        foreach ($valor as $elemento) {

            $texto = trim((string) $elemento);

            if ($texto !== "") {
                $resultado[] = $texto;
            }
        }

        return array_values(
            array_unique($resultado)
        );
    }

    $texto = trim((string) $valor);

    if ($texto === "") {
        return [];
    }

    return [$texto];
}

/*
|--------------------------------------------------------------------------
| RECOMENDACIONES POR CATEGORÍAS
|--------------------------------------------------------------------------
|
| Utiliza como preferencias:
|
| - Libros leídos.
| - Libros favoritos.
| - Libros calificados con nota 4 o 5.
|
*/

function neo4j_recomendar_por_categorias(
    $usuarioId,
    $limite = 8
) {
    $resultado = neo4j_ejecutar(
        "
        MATCH (u:Usuario {mongo_id: \$usuario_id})

        MATCH (u)-[r]->(origen:Libro)

        WHERE type(r) IN [
            'LEYO',
            'FAVORITO',
            'CALIFICO'
        ]

        AND (
            type(r) <> 'CALIFICO'
            OR coalesce(r.nota, 0) >= 4
        )

        MATCH
            (origen)-[:PERTENECE_A]->
            (categoria:Categoria)

        MATCH
            (recomendado:Libro)-[:PERTENECE_A]->
            (categoria)

        WHERE recomendado.mongo_id <> origen.mongo_id

        AND NOT EXISTS {
            MATCH (u)-[interaccion]->(recomendado)

            WHERE type(interaccion) IN [
                'LEYO',
                'FAVORITO',
                'CALIFICO',
                'SOLICITO'
            ]
        }

        RETURN
            recomendado.mongo_id AS libro_id,
            recomendado.codigo AS codigo,
            recomendado.isbn AS isbn,
            recomendado.titulo AS titulo,
            recomendado.estado AS estado,

            collect(
                DISTINCT categoria.nombre
            ) AS motivos,

            count(
                DISTINCT origen
            ) AS coincidencias

        ORDER BY
            coincidencias DESC,
            titulo ASC

        LIMIT \$limite
        ",
        [
            "usuario_id" => (string) $usuarioId,
            "limite" => (int) $limite
        ]
    );

    if ($resultado === null) {
        return [];
    }

    $recomendaciones = [];

    foreach ($resultado as $registro) {

        $libroId = $registro->get("libro_id");

        if ($libroId === null || trim((string) $libroId) === "") {
            continue;
        }

        $recomendaciones[] = [
            "libro_id" => (string) $libroId,

            "codigo" => (string) (
                $registro->get("codigo")
                ?? ""
            ),

            "isbn" => (string) (
                $registro->get("isbn")
                ?? ""
            ),

            "titulo" => (string) (
                $registro->get("titulo")
                ?? "Sin título"
            ),

            "estado" => (string) (
                $registro->get("estado")
                ?? "No disponible"
            ),

            "motivos" => convertirListaNeo4j(
                $registro->get("motivos")
            ),

            "coincidencias" => (int) (
                $registro->get("coincidencias")
                ?? 0
            )
        ];
    }

    return $recomendaciones;
}

/*
|--------------------------------------------------------------------------
| RECOMENDACIONES POR USUARIOS SIMILARES
|--------------------------------------------------------------------------
|
| Busca otros usuarios que tengan libros en común con el usuario actual.
| Luego recomienda libros conocidos por esos usuarios.
|
*/

function neo4j_recomendar_por_usuarios_similares(
    $usuarioId,
    $limite = 8
) {
    $resultado = neo4j_ejecutar(
        "
        MATCH (
            usuarioActual:Usuario {
                mongo_id: \$usuario_id
            }
        )

        MATCH
            (usuarioActual)-[relacionActual]->
            (libroComun:Libro)

        WHERE type(relacionActual) IN [
            'LEYO',
            'FAVORITO',
            'CALIFICO'
        ]

        AND (
            type(relacionActual) <> 'CALIFICO'
            OR coalesce(relacionActual.nota, 0) >= 4
        )

        MATCH
            (usuarioSimilar:Usuario)
            -[relacionSimilar]->
            (libroComun)

        WHERE usuarioSimilar <> usuarioActual

        AND type(relacionSimilar) IN [
            'LEYO',
            'FAVORITO',
            'CALIFICO'
        ]

        WITH
            usuarioActual,
            usuarioSimilar,
            count(DISTINCT libroComun)
                AS coincidenciasUsuario

        MATCH
            (usuarioSimilar)-[otraRelacion]->
            (recomendado:Libro)

        WHERE type(otraRelacion) IN [
            'LEYO',
            'FAVORITO',
            'CALIFICO'
        ]

        AND (
            type(otraRelacion) <> 'CALIFICO'
            OR coalesce(otraRelacion.nota, 0) >= 4
        )

        AND NOT EXISTS {
            MATCH
                (usuarioActual)
                -[interaccion]->
                (recomendado)

            WHERE type(interaccion) IN [
                'LEYO',
                'FAVORITO',
                'CALIFICO',
                'SOLICITO'
            ]
        }

        WITH
            recomendado,
            sum(coincidenciasUsuario) AS puntaje,
            count(DISTINCT usuarioSimilar)
                AS usuariosSimilares

        RETURN
            recomendado.mongo_id AS libro_id,
            recomendado.codigo AS codigo,
            recomendado.isbn AS isbn,
            recomendado.titulo AS titulo,
            recomendado.estado AS estado,
            puntaje,
            usuariosSimilares

        ORDER BY
            puntaje DESC,
            usuariosSimilares DESC,
            titulo ASC

        LIMIT \$limite
        ",
        [
            "usuario_id" => (string) $usuarioId,
            "limite" => (int) $limite
        ]
    );

    if ($resultado === null) {
        return [];
    }

    $recomendaciones = [];

    foreach ($resultado as $registro) {

        $libroId = $registro->get("libro_id");

        if ($libroId === null || trim((string) $libroId) === "") {
            continue;
        }

        $recomendaciones[] = [
            "libro_id" => (string) $libroId,

            "codigo" => (string) (
                $registro->get("codigo")
                ?? ""
            ),

            "isbn" => (string) (
                $registro->get("isbn")
                ?? ""
            ),

            "titulo" => (string) (
                $registro->get("titulo")
                ?? "Sin título"
            ),

            "estado" => (string) (
                $registro->get("estado")
                ?? "No disponible"
            ),

            "puntaje" => (int) (
                $registro->get("puntaje")
                ?? 0
            ),

            "usuarios_similares" => (int) (
                $registro->get("usuariosSimilares")
                ?? 0
            )
        ];
    }

    return $recomendaciones;
}

/*
|--------------------------------------------------------------------------
| RECOMENDACIONES INICIALES
|--------------------------------------------------------------------------
|
| Se utilizan cuando el usuario todavía no tiene suficiente historial.
| Recomienda libros disponibles que todavía no ha explorado.
|
*/

function neo4j_recomendaciones_iniciales(
    $usuarioId,
    $limite = 12
) {
    $resultado = neo4j_ejecutar(
        "
        MATCH (u:Usuario {mongo_id: \$usuario_id})

        MATCH (libro:Libro)

        WHERE libro.estado = 'Disponible'

        AND NOT EXISTS {
            MATCH (u)-[interaccion]->(libro)

            WHERE type(interaccion) IN [
                'LEYO',
                'FAVORITO',
                'CALIFICO',
                'SOLICITO'
            ]
        }

        OPTIONAL MATCH
            (otroUsuario:Usuario)
            -[interaccionPopular]->
            (libro)

        WHERE type(interaccionPopular) IN [
            'LEYO',
            'FAVORITO',
            'CALIFICO'
        ]
        OR interaccionPopular IS NULL

        WITH
            libro,

            sum(
                CASE
                    WHEN type(interaccionPopular) = 'CALIFICO'
                        THEN coalesce(
                            interaccionPopular.nota,
                            0
                        )

                    WHEN type(interaccionPopular) = 'FAVORITO'
                        THEN 3

                    WHEN type(interaccionPopular) = 'LEYO'
                        THEN 2

                    ELSE 0
                END
            ) AS popularidad

        RETURN
            libro.mongo_id AS libro_id,
            libro.codigo AS codigo,
            libro.isbn AS isbn,
            libro.titulo AS titulo,
            libro.estado AS estado,
            popularidad

        ORDER BY
            popularidad DESC,
            titulo ASC

        LIMIT \$limite
        ",
        [
            "usuario_id" => (string) $usuarioId,
            "limite" => (int) $limite
        ]
    );

    if ($resultado === null) {
        return [];
    }

    $recomendaciones = [];

    foreach ($resultado as $registro) {

        $libroId = $registro->get("libro_id");

        if ($libroId === null || trim((string) $libroId) === "") {
            continue;
        }

        $recomendaciones[] = [
            "libro_id" => (string) $libroId,

            "codigo" => (string) (
                $registro->get("codigo")
                ?? ""
            ),

            "isbn" => (string) (
                $registro->get("isbn")
                ?? ""
            ),

            "titulo" => (string) (
                $registro->get("titulo")
                ?? "Sin título"
            ),

            "estado" => (string) (
                $registro->get("estado")
                ?? "Disponible"
            ),

            "puntaje" => (int) (
                $registro->get("popularidad")
                ?? 0
            ),

            "origenes" => [
                "Recomendación inicial"
            ],

            "motivos" => [
                "Libro disponible que todavía no has explorado"
            ]
        ];
    }

    return $recomendaciones;
}

/*
|--------------------------------------------------------------------------
| OBTENER Y UNIFICAR RECOMENDACIONES
|--------------------------------------------------------------------------
*/

function neo4j_obtener_recomendaciones(
    $usuarioId,
    $limite = 12
) {
    $porCategorias = neo4j_recomendar_por_categorias(
        $usuarioId,
        $limite
    );

    $colaborativas =
        neo4j_recomendar_por_usuarios_similares(
            $usuarioId,
            $limite
        );

    $unificadas = [];

    /*
    |--------------------------------------------------------------------------
    | AGREGAR RECOMENDACIONES POR CATEGORÍA
    |--------------------------------------------------------------------------
    */

    foreach ($porCategorias as $recomendacion) {

        $libroId = trim(
            (string) (
                $recomendacion["libro_id"]
                ?? ""
            )
        );

        if ($libroId === "") {
            continue;
        }

        $unificadas[$libroId] = [
            "libro_id" => $libroId,

            "codigo" => $recomendacion["codigo"]
                ?? "",

            "isbn" => $recomendacion["isbn"]
                ?? "",

            "titulo" => $recomendacion["titulo"]
                ?? "Sin título",

            "estado" => $recomendacion["estado"]
                ?? "No disponible",

            "puntaje" => (
                (int) (
                    $recomendacion["coincidencias"]
                    ?? 0
                )
            ) * 3,

            "origenes" => [
                "Categorías relacionadas"
            ],

            "motivos" => $recomendacion["motivos"]
                ?? []
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | AGREGAR RECOMENDACIONES COLABORATIVAS
    |--------------------------------------------------------------------------
    */

    foreach ($colaborativas as $recomendacion) {

        $libroId = trim(
            (string) (
                $recomendacion["libro_id"]
                ?? ""
            )
        );

        if ($libroId === "") {
            continue;
        }

        if (!isset($unificadas[$libroId])) {

            $unificadas[$libroId] = [
                "libro_id" => $libroId,

                "codigo" => $recomendacion["codigo"]
                    ?? "",

                "isbn" => $recomendacion["isbn"]
                    ?? "",

                "titulo" => $recomendacion["titulo"]
                    ?? "Sin título",

                "estado" => $recomendacion["estado"]
                    ?? "No disponible",

                "puntaje" => 0,

                "origenes" => [],

                "motivos" => []
            ];
        }

        $unificadas[$libroId]["puntaje"] +=
            (
                (int) (
                    $recomendacion["puntaje"]
                    ?? 0
                )
            ) * 2;

        $unificadas[$libroId]["origenes"][] =
            "Usuarios con gustos similares";
    }

    /*
    |--------------------------------------------------------------------------
    | LIMPIAR VALORES DUPLICADOS
    |--------------------------------------------------------------------------
    */

    foreach ($unificadas as &$recomendacion) {

        $recomendacion["origenes"] =
            array_values(
                array_unique(
                    array_filter(
                        $recomendacion["origenes"]
                    )
                )
            );

        $recomendacion["motivos"] =
            array_values(
                array_unique(
                    array_filter(
                        $recomendacion["motivos"]
                    )
                )
            );
    }

    unset($recomendacion);

    /*
    |--------------------------------------------------------------------------
    | ORDENAR POR PUNTAJE
    |--------------------------------------------------------------------------
    */

    usort(
        $unificadas,
        function ($a, $b) {

            $puntajeA = (int) (
                $a["puntaje"]
                ?? 0
            );

            $puntajeB = (int) (
                $b["puntaje"]
                ?? 0
            );

            if ($puntajeA === $puntajeB) {

                return strcmp(
                    (string) (
                        $a["titulo"]
                        ?? ""
                    ),
                    (string) (
                        $b["titulo"]
                        ?? ""
                    )
                );
            }

            return $puntajeB <=> $puntajeA;
        }
    );

    $resultadoFinal = array_slice(
        array_values($unificadas),
        0,
        $limite
    );

    /*
    |--------------------------------------------------------------------------
    | RESPALDO PARA USUARIOS SIN HISTORIAL
    |--------------------------------------------------------------------------
    */

    if (empty($resultadoFinal)) {

        return neo4j_recomendaciones_iniciales(
            $usuarioId,
            $limite
        );
    }

    return $resultadoFinal;
}