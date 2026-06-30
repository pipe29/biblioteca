<?phphttps://covers.openlibrary.org/b/isbn/9780156012195-L.jpg

require "config/conexion_mongodb.php";

$id = new MongoDB\BSON\ObjectId($_POST['id']);

$datos = [
    "titulo" => $_POST['titulo'],
    "autor" => $_POST['autor'],
    "categoria" => $_POST['categoria'],
    "estado" => $_POST['estado'],
    "imagen" => $_POST['imagen']
];

mongo_update("libros", ["_id" => $id], $datos);

header("Location: libros.php");
exit;