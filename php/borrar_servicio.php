<?php
session_start();
header('Content-Type: application/json');
require __DIR__ . '/conexion.php';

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

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['mensaje' => 'ID de servicio invalido.']);
    exit;
}

$stmt = $con->prepare('DELETE FROM servicios WHERE id = ?');

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudo preparar el borrado.']);
    exit;
}

$stmt->bind_param('i', $id);

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudo eliminar el servicio.']);
    exit;
}

echo json_encode(['mensaje' => 'Servicio eliminado.']);
?>
