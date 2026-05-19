<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/conexion.php';

$bonos = [];
$resultado = $con->query(
    'SELECT id, titulo, descripcion, fecha_inicio, fecha_fin, precio, activa, tipo_bono
     FROM bonos
     WHERE activa = 1
     ORDER BY fecha_inicio ASC, titulo ASC'
);

if ($resultado) {
    $bonos = $resultado->fetch_all(MYSQLI_ASSOC);
}

echo json_encode($bonos);
?>
