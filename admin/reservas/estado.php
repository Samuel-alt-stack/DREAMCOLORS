<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../../php/admin_auth.php';
require __DIR__ . '/../../php/conexion.php';
require __DIR__ . '/reserva_helper.php';

requireAdminJson();

if ($_SERVER['REQUEST_METHOD'] !== 'PATCH' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['mensaje' => 'Metodo no permitido.']);
    exit;
}

$id = (int)($_GET['id'] ?? 0);
$datos = json_decode(file_get_contents('php://input'), true);
$estado = $datos['estado'] ?? '';
$estadosValidos = ['pendiente', 'confirmada', 'cancelada'];

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['mensaje' => 'ID de reserva invalido.']);
    exit;
}

if (!in_array($estado, $estadosValidos, true)) {
    http_response_code(400);
    echo json_encode(['mensaje' => 'Estado de reserva invalido.']);
    exit;
}

if (!obtenerReservaDetalle($con, $id)) {
    http_response_code(404);
    echo json_encode(['mensaje' => 'Reserva no encontrada.']);
    exit;
}

$stmt = $con->prepare('UPDATE reservas SET estado = ? WHERE id = ?');

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudo preparar el cambio de estado.']);
    exit;
}

$stmt->bind_param('si', $estado, $id);

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudo actualizar el estado.']);
    exit;
}

echo json_encode(['mensaje' => 'Estado actualizado correctamente.', 'reserva' => obtenerReservaDetalle($con, $id)]);
?>
