<?php

require "config/conexion_mongodb.php";

$libros = mongo_find("libros", [], ["sort" => ["fecha_creacion" => -1]]);

?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Libros</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>

body{
    background:#f4f6f9;
}

.card-libro{
    transition:0.3s;
}

.card-libro:hover{
    transform:translateY(-5px);
}

.portada{
    height:350px;
    object-fit:cover;
}

.portada-vacia{
    height:350px;
    background:#e5e7eb;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:60px;
}

</style>

</head>

<body>

<div class="container mt-5">

<div class="d-flex justify-content-between align-items-center">

<h1>📖 Libros</h1>

<a href="agregar_libro.php" class="btn btn-success">
Agregar libro
</a>

</div>

<hr>

<div class="row">

<?php foreach($libros as $libro){ ?>

<div class="col-md-3 mb-4">

<div class="card shadow card-libro">

<?php if(isset($libro->imagen) && !empty($libro->imagen)){ ?>

<img src="<?=$libro->imagen?>" class="card-img-top portada">

<?php } else { ?>

<div class="portada-vacia">
📚
</div>

<?php } ?>

<div class="card-body">

<h5><?=$libro->titulo?></h5>

<p>
✍️ <?=$libro->autor?>
<br>
📂 <?=$libro->categoria?>
<br>
Estado: <?=$libro->estado?>
</p>

<a href="editar_libro.php?id=<?=$libro->_id?>" class="btn btn-warning">
Editar
</a>

<a href="eliminar_libro.php?id=<?=$libro->_id?>" class="btn btn-danger">
Eliminar
</a>

</div>

</div>

</div>

<?php } ?>

</div>

</div>

</body>
</html>