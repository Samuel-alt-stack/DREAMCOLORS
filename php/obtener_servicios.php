<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/conexion.php';
require __DIR__ . '/tipo_servicio_helper.php';

$id = (int)($_GET['id'] ?? 0);
$tipo = $_GET['tipo'] ?? ($_GET['tipoServicio'] ?? '');
$categoria = $_GET['categoria'] ?? '';
$servicios = [];

$selectServicios = '
    SELECT s.id, s.nombre, s.descripcion, s.precio, s.duracion_minutos, s.tipoServicio, s.reservas, ts.categoria
    FROM servicios s
    JOIN tipo_servicios ts ON s.tipoServicio = ts.id
';

if ($id > 0) {
    $stmt = $con->prepare($selectServicios . ' WHERE s.id = ? LIMIT 1');

    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['mensaje' => 'No se pudo preparar la consulta.']);
        exit;
    }

    $stmt->bind_param('i', $id);
    $stmt->execute();
    $servicio = $stmt->get_result()->fetch_assoc();

    if (!$servicio) {
        http_response_code(404);
        echo json_encode(['mensaje' => 'Servicio no encontrado.']);
        exit;
    }

    echo json_encode($servicio);
    exit;
}

if ($tipo !== '' || $categoria !== '') {
    $tipoServicio = resolverTipoServicio($con, $tipo, $categoria);

    if (!$tipoServicio) {
        http_response_code(400);
        echo json_encode(['mensaje' => 'El tipo de servicio no existe.']);
        exit;
    }

    $tipoServicioId = (int)$tipoServicio['id'];
    $stmt = $con->prepare($selectServicios . ' WHERE s.tipoServicio = ? ORDER BY s.nombre');

    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['mensaje' => 'No se pudo preparar la consulta.']);
        exit;
    }

    $stmt->bind_param('i', $tipoServicioId);
    $stmt->execute();
    $resultado = $stmt->get_result();
} else {
    $resultado = $con->query($selectServicios . ' ORDER BY s.nombre');
}

if ($resultado) {
    $servicios = $resultado->fetch_all(MYSQLI_ASSOC);
}

echo json_encode($servicios);
?>
