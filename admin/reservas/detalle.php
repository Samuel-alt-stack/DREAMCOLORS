<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../../php/admin_auth.php';
require __DIR__ . '/../../php/conexion.php';
require __DIR__ . '/reserva_helper.php';

requireAdminJson();

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['mensaje' => 'ID de reserva invalido.']);
    exit;
}

$reserva = obtenerReservaDetalle($con, $id);

if (!$reserva) {
    http_response_code(404);
    echo json_encode(['mensaje' => 'Reserva no encontrada.']);
    exit;
}

echo json_encode($reserva);
?>
