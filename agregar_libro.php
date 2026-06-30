<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Agregar Libro</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>
<body>

<div class="container mt-5">

<h1>Agregar Libro</h1>

<hr>

<form action="guardar_libro.php" method="POST">

<div class="mb-3">
<label>Título</label>
<input type="text" name="titulo" class="form-control" required>
</div>

<div class="mb-3">
<label>Autor</label>
<input type="text" name="autor" class="form-control" required>
</div>

<div class="mb-3">
<label>Categoría</label>
<input type="text" name="categoria" class="form-control" required>
</div>

<div class="mb-3">
<label>Estado</label>
<select name="estado" class="form-control">
<option>Disponible</option>
<option>No disponible</option>
</select>
</div>

<div class="mb-3">
<label>URL de la portada</label>
<input type="text" name="imagen" class="form-control">
</div>

<button class="btn btn-success">
Guardar
</button>

<a href="libros.php" class="btn btn-secondary">
Volver
</a>

</form>

</div>

</body>
</html>