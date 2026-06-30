<?php

$archivo = "data/usuarios.json";

$usuarios = [];

if(file_exists($archivo)){

    $usuarios = json_decode(
        file_get_contents($archivo),
        true
    );

}

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">

<title>Usuarios</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body>

<div class="container mt-5">

<h1>👤 Usuarios</h1>

<hr>

<a
href="agregar_usuario.php"
class="btn btn-success mb-3">

Agregar Usuario

</a>

<table class="table table-bordered">

<tr>

<th>Nombre</th>
<th>Correo</th>
<th>Estado</th>

</tr>

<?php foreach($usuarios as $usuario){ ?>

<tr>

<td><?=$usuario['nombre']?></td>
<td><?=$usuario['correo']?></td>
<td><?=$usuario['estado']?></td>

</tr>

<?php } ?>

</table>

</div>

</body>

</html>