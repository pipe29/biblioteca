<?php

require_once __DIR__ . "/conexion_neo4j.php";

/*
|--------------------------------------------------------------------------
| EJECUTAR CONSULTA SIN DETENER EL SISTEMA
|--------------------------------------------------------------------------
|
| MongoDB seguirá siendo la base principal. Si Neo4j falla, registramos
| el error, pero no rompemos el guardado del préstamo, reseña o favorito.
|
*/

function neo4j_ejecutar($consulta, array $parametros = [])
{
    global $neo4j;

    try {

        return $neo4j->run(
            $consulta,
            $parametros
        );

    } catch (Throwable $e) {

        error_log(
            "Error Neo4j: " .
            $e->getMessage()
        );

        return null;
    }
}

/*
|--------------------------------------------------------------------------
| SINCRONIZAR USUARIO
|--------------------------------------------------------------------------
*/

function neo4j_sincronizar_usuario(
    $usuarioId,
    $nombre,
    $correo
) {
    neo4j_ejecutar(
        "
        MERGE (u:Usuario {mongo_id: \$usuario_id})
        SET
            u.nombre = \$nombre,
            u.correo = \$correo,
            u.fecha_actualizacion = datetime()
        ",
        [
            "usuario_id" => (string) $usuarioId,
            "nombre" => (string) $nombre,
            "correo" => (string) $correo
        ]
    );
}

/*
|--------------------------------------------------------------------------
| SINCRONIZAR LIBRO, AUTOR Y CATEGORÍA
|--------------------------------------------------------------------------
*/

function neo4j_sincronizar_libro(
    $libroId,
    $codigo,
    $isbn,
    $titulo,
    $autor,
    $categoria,
    $estado
) {
    neo4j_ejecutar(
        "
        MERGE (l:Libro {mongo_id: \$libro_id})
        SET
            l.codigo = \$codigo,
            l.isbn = \$isbn,
            l.titulo = \$titulo,
            l.estado = \$estado,
            l.fecha_actualizacion = datetime()

        MERGE (a:Autor {nombre_normalizado: \$autor_normalizado})
        SET a.nombre = \$autor

        MERGE (c:Categoria {
            nombre_normalizado: \$categoria_normalizada
        })
        SET c.nombre = \$categoria

        MERGE (l)-[:ESCRITO_POR]->(a)
        MERGE (l)-[:PERTENECE_A]->(c)
        ",
        [
            "libro_id" => (string) $libroId,
            "codigo" => (string) $codigo,
            "isbn" => (string) $isbn,
            "titulo" => (string) $titulo,
            "autor" => (string) $autor,
            "autor_normalizado" => neo4j_normalizar_texto($autor),
            "categoria" => (string) $categoria,
            "categoria_normalizada" =>
                neo4j_normalizar_texto($categoria),
            "estado" => (string) $estado
        ]
    );
}

/*
|--------------------------------------------------------------------------
| ELIMINAR LIBRO
|--------------------------------------------------------------------------
*/

function neo4j_eliminar_libro($libroId)
{
    neo4j_ejecutar(
        "
        MATCH (l:Libro {mongo_id: \$libro_id})
        DETACH DELETE l
        ",
        [
            "libro_id" => (string) $libroId
        ]
    );
}

/*
|--------------------------------------------------------------------------
| RELACIÓN SOLICITÓ
|--------------------------------------------------------------------------
*/

function neo4j_registrar_solicitud(
    $usuarioId,
    $libroId
) {
    neo4j_ejecutar(
        "
        MERGE (u:Usuario {mongo_id: \$usuario_id})
        MERGE (l:Libro {mongo_id: \$libro_id})

        MERGE (u)-[r:SOLICITO]->(l)

        SET
            r.fecha = datetime(),
            r.estado = 'Solicitado'
        ",
        [
            "usuario_id" => (string) $usuarioId,
            "libro_id" => (string) $libroId
        ]
    );
}

/*
|--------------------------------------------------------------------------
| RELACIÓN LEYÓ
|--------------------------------------------------------------------------
*/

function neo4j_registrar_lectura(
    $usuarioId,
    $libroId
) {
    neo4j_ejecutar(
        "
        MERGE (u:Usuario {mongo_id: \$usuario_id})
        MERGE (l:Libro {mongo_id: \$libro_id})

        MERGE (u)-[r:LEYO]->(l)

        SET r.fecha = datetime()
        ",
        [
            "usuario_id" => (string) $usuarioId,
            "libro_id" => (string) $libroId
        ]
    );
}

/*
|--------------------------------------------------------------------------
| RELACIÓN FAVORITO
|--------------------------------------------------------------------------
*/

function neo4j_agregar_favorito(
    $usuarioId,
    $libroId
) {
    neo4j_ejecutar(
        "
        MERGE (u:Usuario {mongo_id: \$usuario_id})
        MERGE (l:Libro {mongo_id: \$libro_id})

        MERGE (u)-[r:FAVORITO]->(l)

        SET r.fecha = datetime()
        ",
        [
            "usuario_id" => (string) $usuarioId,
            "libro_id" => (string) $libroId
        ]
    );
}

function neo4j_eliminar_favorito(
    $usuarioId,
    $libroId
) {
    neo4j_ejecutar(
        "
        MATCH
            (u:Usuario {mongo_id: \$usuario_id})
            -[r:FAVORITO]->
            (l:Libro {mongo_id: \$libro_id})

        DELETE r
        ",
        [
            "usuario_id" => (string) $usuarioId,
            "libro_id" => (string) $libroId
        ]
    );
}

/*
|--------------------------------------------------------------------------
| RELACIÓN CALIFICÓ
|--------------------------------------------------------------------------
*/

function neo4j_registrar_calificacion(
    $usuarioId,
    $libroId,
    $calificacion
) {
    neo4j_ejecutar(
        "
        MERGE (u:Usuario {mongo_id: \$usuario_id})
        MERGE (l:Libro {mongo_id: \$libro_id})

        MERGE (u)-[r:CALIFICO]->(l)

        SET
            r.nota = \$calificacion,
            r.fecha = datetime()
        ",
        [
            "usuario_id" => (string) $usuarioId,
            "libro_id" => (string) $libroId,
            "calificacion" => (int) $calificacion
        ]
    );
}

/*
|--------------------------------------------------------------------------
| NORMALIZACIÓN
|--------------------------------------------------------------------------
*/

function neo4j_normalizar_texto($texto)
{
    $texto = mb_strtolower(
        trim((string) $texto),
        "UTF-8"
    );

    $texto = strtr(
        $texto,
        [
            "á" => "a",
            "é" => "e",
            "í" => "i",
            "ó" => "o",
            "ú" => "u",
            "ü" => "u",
            "ñ" => "n"
        ]
    );

    $texto = preg_replace(
        '/[^\p{L}\p{N}\s]/u',
        "",
        $texto
    );

    $texto = preg_replace(
        '/\s+/',
        " ",
        $texto
    );

    return trim($texto);
}