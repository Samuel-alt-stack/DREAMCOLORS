<?php
session_start();
header('Content-Type: application/json');

require_once 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['mensaje' => 'Metodo no permitido.']);
    exit;
}

$datos = json_decode(file_get_contents('php://input'), true);

if (!is_array($datos)) {
    http_response_code(400);
    echo json_encode(['mensaje' => 'Datos invalidos.']);
    exit;
}

$email = trim($datos['email'] ?? '');
$password = $datos['password'] ?? '';

if ($email === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['mensaje' => 'Todos los campos son obligatorios.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['mensaje' => 'El email no es valido.']);
    exit;
}

$sql = $con->prepare('SELECT id, nombre, apellido, email, telefono, password, rol FROM usuarios WHERE email = ?');

if (!$sql) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudo preparar la consulta.']);
    exit;
}

$sql->bind_param('s', $email);

if (!$sql->execute()) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudo iniciar sesion.']);
    exit;
}

$resultado = $sql->get_result();
$usuario = $resultado->fetch_assoc();

if (!$usuario || !password_verify($password, $usuario['password'])) {
    http_response_code(401);
    echo json_encode(['mensaje' => 'Email o contrasena incorrectos.']);
    exit;
}

session_regenerate_id(true);

$_SESSION['usuario'] = [
    'id' => $usuario['id'],
    'nombre' => $usuario['nombre'],
    'apellido' => $usuario['apellido'],
    'email' => $usuario['email'],
    'telefono' => $usuario['telefono'],
    'rol' => $usuario['rol']
];

echo json_encode([
    'mensaje' => 'Inicio de sesion correcto.',
    'usuario' => $_SESSION['usuario']
]);

$con->close();
?>
