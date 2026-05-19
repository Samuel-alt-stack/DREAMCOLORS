<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../php/admin_auth.php';
requireAdminJson();
require_once __DIR__ . '/../../php/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['mensaje' => 'Metodo no permitido.']);
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['mensaje' => 'Horario invalido.']);
    exit;
}

$stmt = $con->prepare('DELETE FROM horarios WHERE id = ?');

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudo preparar el borrado.']);
    exit;
}

$stmt->bind_param('i', $id);

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudo borrar el horario.']);
    exit;
}

if ($stmt->affected_rows === 0) {
    http_response_code(404);
    echo json_encode(['mensaje' => 'El horario no existe.']);
    exit;
}

echo json_encode(['mensaje' => 'Horario borrado correctamente.']);
?>
