<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../php/admin_auth.php';
requireAdminJson();
require_once __DIR__ . '/../../php/conexion.php';
require_once __DIR__ . '/horario_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['mensaje' => 'Metodo no permitido.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    $input = $_POST;
}

$diaSemana = trim($input['dia_semana'] ?? '');

if (!esDiaHorarioValido($diaSemana)) {
    http_response_code(400);
    echo json_encode(['mensaje' => 'El dia debe ser Lunes, Martes, Miércoles, Jueves, Viernes o Sábado.']);
    exit;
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

$stmt = $con->prepare('INSERT INTO horarios (dia_semana, horario_inicio, horario_fin) VALUES (?, ?, ?)');

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudo preparar el horario.']);
    exit;
}

$stmt->bind_param('sss', $diaSemana, $horarioInicio, $horarioFin);

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudo crear el horario.']);
    exit;
}

echo json_encode([
    'mensaje' => 'Horario creado correctamente.',
    'horario' => [
        'id' => $stmt->insert_id,
        'dia_semana' => $diaSemana,
        'horario_inicio' => $horarioInicio,
        'horario_fin' => $horarioFin
    ]
]);
?>
