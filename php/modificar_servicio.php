<?php
session_start();
header('Content-Type: application/json');
require __DIR__ . '/conexion.php';
require __DIR__ . '/tipo_servicio_helper.php';

if (($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['mensaje' => 'No autorizado.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['mensaje' => 'Metodo no permitido.']);
    exit;
}

$id = (int)($_POST['id'] ?? 0);
$nombre = trim($_POST['nombre'] ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$precio = $_POST['precio'] ?? '';
$duracion = $_POST['duracion_minutos'] ?? '';
$tipo = $_POST['tipoServicio'] ?? '';
$categoria = $_POST['categoria'] ?? '';
$tipoServicio = resolverTipoServicio($con, $tipo, $categoria);

$errores = [];
if ($id <= 0) {
    $errores[] = 'ID invalido.';
}
if ($nombre === '') {
    $errores[] = 'El nombre es obligatorio.';
}
if (!is_numeric($precio) || (float)$precio < 0) {
    $errores[] = 'Precio invalido.';
}
if (!is_numeric($duracion) || (int)$duracion <= 0) {
    $errores[] = 'Duracion invalida.';
}
if (!$tipoServicio) {
    $errores[] = 'El tipo de servicio no existe.';
}

if ($errores) {
    http_response_code(400);
    echo json_encode(['mensaje' => 'Revisa los datos.', 'errores' => $errores]);
    exit;
}

$precio = (float)$precio;
$duracion = (int)$duracion;
$tipoServicioId = (int)$tipoServicio['id'];
$stmt = $con->prepare('UPDATE servicios SET nombre = ?, descripcion = ?, precio = ?, duracion_minutos = ?, tipoServicio = ? WHERE id = ?');

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudo preparar la modificacion.']);
    exit;
}

$stmt->bind_param('ssdiii', $nombre, $descripcion, $precio, $duracion, $tipoServicioId, $id);

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudo modificar el servicio.']);
    exit;
}

echo json_encode(['mensaje' => 'Servicio modificado correctamente.']);
?>
