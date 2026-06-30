<?php

$archivo = "data/resenas.json";

$resenas = [];

if(file_exists($archivo)){

    $resenas = json_decode(
        file_get_contents($archivo),
        true
    );

}

?>

<!DOCTYPE html>
<html lang="es">
<head>

<meta charset="UTF-8">

<title>Reseñas</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body>

<div class="container mt-5">

<h1>⭐ Reseñas</h1>

<hr>

<a
href="agregar_resena.php"
class="btn btn-success mb-3">

Agregar Reseña

</a>

<table class="table table-bordered">

<tr>

<th>Usuario</th>
<th>Libro</th>
<th>Calificación</th>
<th>Comentario</th>

</tr>

<?php foreach($resenas as $resena){ ?>

<tr>

<td><?=$resena['usuario']?></td>
<td><?=$resena['libro']?></td>
<td>

<?php

for($i=1;$i<=$resena['calificacion'];$i++){

    echo "⭐";

}

?>

</td>
<td><?=$resena['comentario']?></td>

</tr>

<?php } ?>

</table>

</div>

</body>
</html>