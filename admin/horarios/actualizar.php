<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../php/admin_auth.php';
requireAdminJson();
require_once __DIR__ . '/../../php/conexion.php';
require_once __DIR__ . '/horario_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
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

$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    $input = $_POST;
}

[$horarioInicio, $horarioFin, $error] = validarRangoHorario(
    $input['horario_inicio'] ?? null,
    $input['horario_fin'] ?? null
);

if ($error) {
    http_response_code(400);
    echo json_encode(['mensaje' => $error]);
    exit;
}

$stmt = $con->prepare('SELECT id FROM horarios WHERE id = ? LIMIT 1');

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudo validar el horario.']);
    exit;
}

$stmt->bind_param('i', $id);
$stmt->execute();

if ($stmt->get_result()->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['mensaje' => 'El horario no existe.']);
    exit;
}

$stmt = $con->prepare('UPDATE horarios SET horario_inicio = ?, horario_fin = ? WHERE id = ?');

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudo preparar la actualizacion.']);
    exit;
}

$stmt->bind_param('ssi', $horarioInicio, $horarioFin, $id);

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudo guardar el horario.']);
    exit;
}

echo json_encode([
    'mensaje' => 'Horario guardado correctamente.',
    'horario' => [
        'id' => $id,
        'horario_inicio' => $horarioInicio,
        'horario_fin' => $horarioFin
    ]
]);
?>
