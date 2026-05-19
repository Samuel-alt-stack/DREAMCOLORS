<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../../../php/admin_auth.php';
require __DIR__ . '/../../../php/conexion.php';
require __DIR__ . '/../reserva_helper.php';

requireAdminJson();

$sql = "
    SELECT
        r.id,
        r.fecha_hora,
        r.estado,
        u.id AS usuario_id,
        u.nombre AS cliente_nombre,
        u.apellido AS cliente_apellido,
        u.email AS cliente_email,
        u.telefono AS cliente_telefono,
        s.id AS servicio_id,
        s.nombre AS servicio_nombre,
        s.precio,
        s.duracion_minutos,
        ts.categoria
    FROM reservas r
    INNER JOIN usuarios u ON r.usuario_id = u.id
    INNER JOIN servicios s ON r.servicio_id = s.id
    INNER JOIN tipo_servicios ts ON s.tipoServicio = ts.id
    WHERE r.estado != 'cancelada'
    ORDER BY r.fecha_hora ASC
";

$resultado = $con->query($sql);
$reservas = [];

if ($resultado) {
    while ($row = $resultado->fetch_assoc()) {
        $reservas[] = mapearReserva($row);
    }
}

echo json_encode($reservas);
?>
