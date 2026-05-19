<?php
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/conexion.php';
require __DIR__ . '/reserva_cliente_helper.php';

$servicioId = (int)($_GET['servicio_id'] ?? 0);
$fecha = trim($_GET['fecha'] ?? '');

if ($servicioId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
    http_response_code(400);
    echo json_encode(['mensaje' => 'Servicio o fecha invalida.']);
    exit;
}

$servicio = obtenerServicioReserva($con, $servicioId);

if (!$servicio) {
    http_response_code(404);
    echo json_encode(['mensaje' => 'Servicio no encontrado.']);
    exit;
}

echo json_encode(generarDisponibilidad($con, $servicio, $fecha));
?>
