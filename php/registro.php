<?php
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

$nombre = trim($datos['nombre'] ?? '');
$apellido = trim($datos['apellido'] ?? '');
$email = trim($datos['email'] ?? '');
$telefono = trim($datos['telefono'] ?? '');
$password = $datos['password'] ?? '';

if ($nombre === '' || $apellido === '' || $email === '' || $telefono === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['mensaje' => 'Todos los campos son obligatorios.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['mensaje' => 'El email no es valido.']);
    exit;
}

if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['mensaje' => 'La contrasena debe tener al menos 6 caracteres.']);
    exit;
}

$sql = $con->prepare('SELECT id FROM usuarios WHERE email = ?');

if (!$sql) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudo preparar la consulta.']);
    exit;
}

$sql->bind_param('s', $email);

if (!$sql->execute()) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudo comprobar el email.']);
    exit;
}

$result = $sql->get_result();

if ($result->num_rows > 0) {
    http_response_code(400);
    echo json_encode(['mensaje' => 'Este email ya esta registrado.']);
    exit;
}

$passwordSeguro = password_hash($password, PASSWORD_DEFAULT);

$sql = $con->prepare(
    'INSERT INTO usuarios (nombre, apellido, email, telefono, password)
     VALUES (?, ?, ?, ?, ?)'
);

if (!$sql) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudo preparar el registro.']);
    exit;
}

$sql->bind_param('sssss', $nombre, $apellido, $email, $telefono, $passwordSeguro);

if ($sql->execute()) {
    http_response_code(201);
    echo json_encode(['mensaje' => 'Usuario registrado correctamente.']);
} else {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudo registrar el usuario.']);
}

$con->close();
?>
