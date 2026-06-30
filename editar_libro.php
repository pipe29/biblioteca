<?php

require "config/conexion_mongodb.php";

$id = new MongoDB\BSON\ObjectId($_GET['id']);

$resultado = mongo_find("libros", ["_id" => $id]);

$libro = $resultado[0];

?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Editar Libro</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>
<body>

<div class="container mt-5">

<h1>Editar Libro</h1>

<hr>

<form action="actualizar_libro.php" method="POST">

<input type="hidden" name="id" value="<?=$libro->_id?>">

<div class="mb-3">
<label>Título</label>
<input type="text" name="titulo" class="form-control" value="<?=$libro->titulo?>" required>
</div>

<div class="mb-3">
<label>Autor</label>
<input type="text" name="autor" class="form-control" value="<?=$libro->autor?>" required>
</div>

<div class="mb-3">
<label>Categoría</label>
<input type="text" name="categoria" class="form-control" value="<?=$libro->categoria?>" required>
</div>

<div class="mb-3">
<label>Estado</label>
<select name="estado" class="form-control">

<option value="Disponible" <?=$libro->estado == "Disponible" ? "selected" : ""?>>
Disponible
</option>

<option value="No disponible" <?=$libro->estado == "No disponible" ? "selected" : ""?>>
No disponible
</option>

</select>
</div>

<div class="mb-3">
<label>URL de la portada</label>
<input type="text" name="imagen" class="form-control" value="<?=$libro->imagen?>">
</div>

<button class="btn btn-primary">
Actualizar
</button>

<a href="libros.php" class="btn btn-secondary">
Volver
</a>

</form>

</div>

</body>
</html>