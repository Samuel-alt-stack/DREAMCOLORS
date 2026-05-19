<?php
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/conexion.php';
require __DIR__ . '/reserva_cliente_helper.php';

$usuario = requerirUsuarioJson();
$usuarioId = (int)$usuario['id'];

$stmt = $con->prepare("
    SELECT
        r.id,
        r.fecha_hora,
        r.estado,
        s.id AS servicio_id,
        s.nombre AS servicio_nombre,
        s.precio,
        s.duracion_minutos,
        ts.categoria
    FROM reservas r
    INNER JOIN servicios s ON r.servicio_id = s.id
    INNER JOIN tipo_servicios ts ON s.tipoServicio = ts.id
    WHERE r.usuario_id = ?
    ORDER BY r.fecha_hora DESC
");

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudieron cargar tus reservas.']);
    exit;
}

$stmt->bind_param('i', $usuarioId);
$stmt->execute();
$resultado = $stmt->get_result();
$reservas = [];

while ($row = $resultado->fetch_assoc()) {
    $reservas[] = [
        'id' => (int)$row['id'],
        'fecha_hora' => str_replace(' ', 'T', $row['fecha_hora']),
        'estado' => $row['estado'],
        'servicio' => [
            'id' => (int)$row['servicio_id'],
            'nombre' => $row['servicio_nombre'],
            'precio' => (float)$row['precio'],
            'duracion_minutos' => (int)$row['duracion_minutos'],
            'categoria' => $row['categoria']
        ]
    ];
}

echo json_encode($reservas);
?>
