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
$fechaHora = normalizarFechaHora($datos['fecha_hora'] ?? null);

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['mensaje' => 'ID de reserva invalido.']);
    exit;
}

if (!$fechaHora) {
    http_response_code(400);
    echo json_encode(['mensaje' => 'Fecha y hora invalidas.']);
    exit;
}

$reserva = obtenerReservaDetalle($con, $id);

if (!$reserva) {
    http_response_code(404);
    echo json_encode(['mensaje' => 'Reserva no encontrada.']);
    exit;
}

$finNuevo = calcularFin($fechaHora, (int)$reserva['servicio']['duracion_minutos']);

if (!estaDentroDeHorario($con, $fechaHora, $finNuevo)) {
    http_response_code(400);
    echo json_encode(['mensaje' => 'La nueva hora esta fuera del horario laboral.']);
    exit;
}

if (haySolapamiento($con, $id, $fechaHora, $finNuevo)) {
    http_response_code(400);
    echo json_encode(['mensaje' => 'La nueva hora se solapa con otra reserva pendiente o confirmada.']);
    exit;
}

$stmt = $con->prepare('UPDATE reservas SET fecha_hora = ? WHERE id = ?');

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudo preparar la reprogramacion.']);
    exit;
}

$stmt->bind_param('si', $fechaHora, $id);

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudo reprogramar la reserva.']);
    exit;
}

echo json_encode(['mensaje' => 'Reserva reprogramada correctamente.', 'reserva' => obtenerReservaDetalle($con, $id)]);
?>
