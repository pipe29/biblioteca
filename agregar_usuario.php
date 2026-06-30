<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">

<title>Agregar Usuario</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body>

<div class="container mt-5">

<h1>Agregar Usuario</h1>

<hr>

<form action="guardar_usuario.php" method="POST">

<div class="mb-3">

<label>Nombre</label>

<input
type="text"
name="nombre"
class="form-control"
required>

</div>

<div class="mb-3">

<label>Correo</label>

<input
type="email"
name="correo"
class="form-control"
required>

</div>

<div class="mb-3">

<label>Estado</label>

<select
name="estado"
class="form-control">

<option>Activo</option>
<option>Inactivo</option>

</select>

</div>

<button class="btn btn-success">

Guardar

</button>

</form>

</div>

</body>

</html>