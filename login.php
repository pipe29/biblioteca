<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Biblioteca Inteligente</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>
<body class="bg-dark">

<div class="container">

<div class="row vh-100 justify-content-center align-items-center">

<div class="col-md-4">

<div class="card shadow">

<div class="card-body">

<h2 class="text-center mb-4">
📚 Biblioteca Inteligente
</h2>

<form action="controllers/procesar_login.php" method="POST">

<div class="mb-3">

<label class="form-label">
Correo
</label>

<input
type="email"
name="correo"
class="form-control"
required>

</div>

<div class="mb-3">

<label class="form-label">
Contraseña
</label>

<input
type="password"
name="password"
class="form-control"
required>

</div>

<button class="btn btn-primary w-100">
Ingresar
</button>

</form>

</div>

</div>

</div>

</div>

</div>

</body>
</html>