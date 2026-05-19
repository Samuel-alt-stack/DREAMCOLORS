<?php
function formatearFechaMysqlAIso(string $fecha): string
{
    return str_replace(' ', 'T', $fecha);
}

function normalizarFechaHora(?string $fechaHora): ?string
{
    if (!$fechaHora) {
        return null;
    }

    $fechaHora = trim($fechaHora);
    $fechaHora = str_replace('T', ' ', $fechaHora);

    try {
        $date = new DateTime($fechaHora);
        return $date->format('Y-m-d H:i:s');
    } catch (Exception $e) {
        return null;
    }
}

function calcularFin(string $inicio, int $duracionMinutos): string
{
    $date = new DateTime($inicio);
    $date->modify('+' . $duracionMinutos . ' minutes');
    return $date->format('Y-m-d H:i:s');
}

function mapearReserva(array $row): array
{
    $inicio = $row['fecha_hora'];
    $fin = calcularFin($inicio, (int)$row['duracion_minutos']);

    return [
        'id' => (int)$row['id'],
        'title' => $row['servicio_nombre'] . ' - ' . $row['cliente_nombre'],
        'start' => formatearFechaMysqlAIso($inicio),
        'end' => formatearFechaMysqlAIso($fin),
        'estado' => $row['estado'],
        'fecha_hora' => formatearFechaMysqlAIso($inicio),
        'cliente' => [
            'id' => (int)$row['usuario_id'],
            'nombre' => $row['cliente_nombre'],
            'apellido' => $row['cliente_apellido'],
            'telefono' => $row['cliente_telefono'],
            'email' => $row['cliente_email']
        ],
        'servicio' => [
            'id' => (int)$row['servicio_id'],
            'nombre' => $row['servicio_nombre'],
            'precio' => (float)$row['precio'],
            'duracion_minutos' => (int)$row['duracion_minutos'],
            'categoria' => $row['categoria']
        ]
    ];
}

function obtenerReservaDetalle(mysqli $con, int $id): ?array
{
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
        WHERE r.id = ?
        LIMIT 1
    ";

    $stmt = $con->prepare($sql);

    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    return $row ? mapearReserva($row) : null;
}

function haySolapamiento(mysqli $con, int $reservaId, string $inicioNuevo, string $finNuevo): bool
{
    $sql = "
        SELECT r.id
        FROM reservas r
        INNER JOIN servicios s ON r.servicio_id = s.id
        WHERE r.estado IN ('pendiente', 'confirmada')
          AND r.id != ?
          AND ? < DATE_ADD(r.fecha_hora, INTERVAL s.duracion_minutos MINUTE)
          AND ? > r.fecha_hora
        LIMIT 1
    ";

    $stmt = $con->prepare($sql);

    if (!$stmt) {
        return true;
    }

    $stmt->bind_param('iss', $reservaId, $inicioNuevo, $finNuevo);
    $stmt->execute();

    return $stmt->get_result()->num_rows > 0;
}

function estaDentroDeHorario(mysqli $con, string $inicio, string $fin): bool
{
    $count = $con->query('SELECT COUNT(*) AS total FROM horarios');

    if (!$count || (int)$count->fetch_assoc()['total'] === 0) {
        return true;
    }

    $dias = [
        'Monday' => 'Lunes',
        'Tuesday' => 'Martes',
        'Wednesday' => 'Miércoles',
        'Thursday' => 'Jueves',
        'Friday' => 'Viernes',
        'Saturday' => 'Sábado',
        'Sunday' => 'Domingo'
    ];

    $inicioDate = new DateTime($inicio);
    $finDate = new DateTime($fin);
    $dia = $dias[$inicioDate->format('l')] ?? '';
    $horaInicio = $inicioDate->format('H:i:s');
    $horaFin = $finDate->format('H:i:s');

    $stmt = $con->prepare("
        SELECT id
        FROM horarios
        WHERE dia_semana = ?
          AND horario_inicio <= ?
          AND horario_fin >= ?
        LIMIT 1
    ");

    if (!$stmt) {
        return true;
    }

    $stmt->bind_param('sss', $dia, $horaInicio, $horaFin);
    $stmt->execute();

    return $stmt->get_result()->num_rows > 0;
}
?>
