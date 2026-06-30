<?php
session_start();

if(!isset($_SESSION['usuario'])){
    header("Location: login.php");
    exit;
}

require "config/conexion_mongodb.php";

$libros = mongo_find("libros");

$usuarios = json_decode(file_get_contents("data/usuarios.json"), true);
$resenas = json_decode(file_get_contents("data/resenas.json"), true);

$totalLibros = count($libros);
$totalUsuarios = count($usuarios);
$totalResenas = count($resenas);
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Biblioteca Inteligente</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>

body{
    background:#f4f6f9;
}

.sidebar{
    position:fixed;
    top:0;
    left:0;
    width:250px;
    height:100vh;
    background:#212529;
    padding-top:20px;
}

.sidebar a{
    color:white;
    text-decoration:none;
    display:block;
    padding:15px;
    transition:0.3s;
}

.sidebar a:hover{
    background:#0d6efd;
}

.main{
    margin-left:270px;
    padding:30px;
}

.card-dashboard{
    background:white;
    border-radius:15px;
    padding:25px;
    box-shadow:0px 5px 15px rgba(0,0,0,.1);
}

</style>

</head>
<body>

<!-- MENU LATERAL -->

<div class="sidebar">

<h3 class="text-center text-white">
📚 Biblioteca
</h3>

<hr class="text-white">

<a href="dashboard.php">
🏠 Dashboard
</a>

<a href="libros.php">
📖 Libros
</a>

<a href="usuarios.php">
👤 Usuarios
</a>

<a href="resenas.php">
⭐ Reseñas
</a>

<a href="recomendaciones.php">
🤖 Recomendaciones
</a>
<a href="logout.php">
🚪 Cerrar sesión
</a>

</div>


<!-- CONTENIDO PRINCIPAL -->

<div class="main">

<div class="card-dashboard">

<h3>
Bienvenido <?=$_SESSION['usuario']?> 👋
</h3>

<hr>

<div class="row">

<div class="col-md-4 mb-4">

<div class="card shadow border-primary">

<div class="card-body text-center">

<h1>📖</h1>

<h2><?=$totalLibros?></h2>

<h5>Libros</h5>

<a href="libros.php" class="btn btn-primary">
Ver
</a>

</div>

</div>

</div>


<div class="col-md-4 mb-4">

<div class="card shadow border-success">

<div class="card-body text-center">

<h1>👤</h1>

<h2><?=$totalUsuarios?></h2>

<h5>Usuarios</h5>

<a href="usuarios.php" class="btn btn-success">
Ver
</a>

</div>

</div>

</div>


<div class="col-md-4 mb-4">

<div class="card shadow border-warning">

<div class="card-body text-center">

<h1>⭐</h1>

<h2><?=$totalResenas?></h2>

<h5>Reseñas</h5>

<a href="resenas.php" class="btn btn-warning">
Ver
</a>

</div>

</div>

</div>

</div>


<hr>

<h2>🤖 Sistema de Recomendación con Neo4j</h2>

<div class="card shadow">

<div class="card-body">

<ul>

<li>Usuarios conectados con libros mediante relaciones CALIFICO.</li>

<li>Los libros pertenecen a categorías mediante PERTENECE_A.</li>

<li>El sistema permite generar recomendaciones inteligentes.</li>

<li>Neo4j permite descubrir relaciones entre usuarios y libros.</li>

<li>Se pueden generar recomendaciones basadas en categorías y preferencias.</li>

</ul>

</div>

</div>

</div>

</div>

</body>
</html>

