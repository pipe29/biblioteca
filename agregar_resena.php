<!DOCTYPE html>
<html lang="es">
<head>

<meta charset="UTF-8">

<title>Agregar Reseña</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body>

<div class="container mt-5">

<h1>Agregar Reseña</h1>

<hr>

<form action="guardar_resena.php" method="POST">

<div class="mb-3">

<label>Usuario</label>

<input
type="text"
name="usuario"
class="form-control"
required>

</div>

<div class="mb-3">

<label>Libro</label>

<input
type="text"
name="libro"
class="form-control"
required>

</div>

<div class="mb-3">

<label>Calificación</label>

<input
type="number"
name="calificacion"
min="1"
max="5"
class="form-control"
required>

</div>

<div class="mb-3">

<label>Comentario</label>

<textarea
name="comentario"
class="form-control"></textarea>

</div>

<button class="btn btn-success">

Guardar

</button>

</form>

</div>

</body>
</html>