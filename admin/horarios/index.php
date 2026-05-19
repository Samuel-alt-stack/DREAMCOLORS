<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../php/admin_auth.php';
requireAdminJson();
require_once __DIR__ . '/../../php/conexion.php';

$sql = "
    SELECT id, horario_inicio, horario_fin, dia_semana
    FROM horarios
    ORDER BY FIELD(dia_semana, 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado')
";

$resultado = $con->query($sql);

if (!$resultado) {
    http_response_code(500);
    echo json_encode(['mensaje' => 'No se pudieron cargar los horarios.']);
    exit;
}

$horarios = [];

while ($row = $resultado->fetch_assoc()) {
    $horarios[] = [
        'id' => (int)$row['id'],
        'dia_semana' => $row['dia_semana'],
        'horario_inicio' => $row['horario_inicio'],
        'horario_fin' => $row['horario_fin']
    ];
}

echo json_encode($horarios);
?>
