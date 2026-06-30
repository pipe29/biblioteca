<?php

session_start();

$correo = $_POST['correo'];
$password = $_POST['password'];

$usuarios = json_decode(
    file_get_contents("../data/login.json"),
    true
);

foreach($usuarios as $usuario){

    if(
        $usuario['correo'] == $correo
        &&
        $usuario['password'] == $password
    ){

        $_SESSION['usuario'] = $usuario['nombre'];

        header("Location: ../dashboard.php");
        exit;

    }

}

header("Location: ../login.php");

?>