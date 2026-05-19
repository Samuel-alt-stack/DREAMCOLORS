<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/conexion.php';

$promociones = [];
$resultado = $con->query(
    'SELECT id, titulo, descripcion, fecha_inicio, fecha_fin, precio_promocion, activa
     FROM promociones
     WHERE activa = 1
     ORDER BY fecha_inicio ASC, titulo ASC'
);

if ($resultado) {
    $promociones = $resultado->fetch_all(MYSQLI_ASSOC);
}

echo json_encode($promociones);
?>
