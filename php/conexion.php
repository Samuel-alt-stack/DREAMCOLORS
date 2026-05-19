<?php
$servidor = 'localhost';
$usuario = 'root';
$password = '';
$baseDeDatos = 'dreamcolors';

$con = new mysqli($servidor, $usuario, $password, $baseDeDatos);

if ($con->connect_error) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'Error al conectar con la base de datos.']);
    exit;
}

$con->set_charset('utf8mb4');
?>
