<?php
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/conexion.php';
require __DIR__ . '/reserva_cliente_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['mensaje' => 'Metodo no permitido.']);
    exit;
}

$usuario = requerirUsuarioJson();
$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    $input = $_POST;
}

$servicioId = (int)($input['servicio_id'] ?? 0);
$fechaHora = normalizarFechaReserva($input['fecha_hora'] ?? null);

if ($servicioId <= 0 || !$fechaHora) {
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

$error = validarFechaHoraDisponible($con, $servicio, $fechaHora);

if ($error) {
    http_response_code(400);
    echo json_encode(['mensaje' => $error]);
    exit;
}

$estado = 'pendiente';
$usuarioId = (int)$usuario['id'];
$stmt = $con->prepare('INSERT INTO reservas (usuario_id, servicio_id, fecha_hora, estado) VALUES (?, ?, ?, ?)');

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudo preparar la reserva.']);
    exit;
}

$stmt->bind_param('iiss', $usuarioId, $servicioId, $fechaHora, $estado);

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudo crear la reserva.']);
    exit;
}

$reservaId = $stmt->insert_id;
$increment = $con->prepare('UPDATE servicios SET reservas = reservas + 1 WHERE id = ?');

if ($increment) {
    $increment->bind_param('i', $servicioId);
    $increment->execute();
}

echo json_encode([
    'message' => 'Reserva creada correctamente',
    'mensaje' => 'Reserva creada correctamente.',
    'reserva' => [
        'id' => (int)$reservaId,
        'servicio_id' => $servicioId,
        'fecha_hora' => str_replace(' ', 'T', $fechaHora),
        'estado' => $estado
    ]
]);
?>
