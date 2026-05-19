<?php
date_default_timezone_set('Europe/Madrid');

function usuarioAutenticado(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    return $_SESSION['usuario'] ?? null;
}

function requerirUsuarioJson(): array
{
    $usuario = usuarioAutenticado();

    if (!$usuario) {
        http_response_code(401);
        echo json_encode(['mensaje' => 'Debes iniciar sesion para reservar.']);
        exit;
    }

    return $usuario;
}

function normalizarFechaReserva(?string $fechaHora): ?string
{
    if (!$fechaHora) {
        return null;
    }

    $fechaHora = trim(str_replace('T', ' ', $fechaHora));

    try {
        return (new DateTime($fechaHora))->format('Y-m-d H:i:s');
    } catch (Exception $e) {
        return null;
    }
}

function obtenerServicioReserva(mysqli $con, int $servicioId): ?array
{
    $stmt = $con->prepare("
        SELECT s.id, s.nombre, s.descripcion, s.precio, s.duracion_minutos, s.tipoServicio, ts.categoria
        FROM servicios s
        INNER JOIN tipo_servicios ts ON s.tipoServicio = ts.id
        WHERE s.id = ?
        LIMIT 1
    ");

    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('i', $servicioId);
    $stmt->execute();
    $servicio = $stmt->get_result()->fetch_assoc();

    return $servicio ?: null;
}

function diaSemanaReserva(string $fecha): ?string
{
    $dias = [
        'Monday' => 'Lunes',
        'Tuesday' => 'Martes',
        'Wednesday' => 'Miércoles',
        'Thursday' => 'Jueves',
        'Friday' => 'Viernes',
        'Saturday' => 'Sábado'
    ];

    $nombreDia = (new DateTime($fecha))->format('l');
    return $dias[$nombreDia] ?? null;
}

function obtenerHorarioDia(mysqli $con, string $fecha): ?array
{
    $dia = diaSemanaReserva($fecha);

    if (!$dia) {
        return null;
    }

    $stmt = $con->prepare("
        SELECT id, horario_inicio, horario_fin, dia_semana
        FROM horarios
        WHERE dia_semana = ?
        ORDER BY horario_inicio
        LIMIT 1
    ");

    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('s', $dia);
    $stmt->execute();
    $horario = $stmt->get_result()->fetch_assoc();

    return $horario ?: null;
}

function calcularFinReserva(string $inicio, int $duracionMinutos): string
{
    $date = new DateTime($inicio);
    $date->modify('+' . $duracionMinutos . ' minutes');
    return $date->format('Y-m-d H:i:s');
}

function haySolapamientoReserva(mysqli $con, string $inicioNuevo, string $finNuevo): bool
{
    $sql = "
        SELECT r.id
        FROM reservas r
        INNER JOIN servicios s ON r.servicio_id = s.id
        WHERE r.estado IN ('pendiente', 'confirmada')
          AND ? < DATE_ADD(r.fecha_hora, INTERVAL s.duracion_minutos MINUTE)
          AND ? > r.fecha_hora
        LIMIT 1
    ";

    $stmt = $con->prepare($sql);

    if (!$stmt) {
        return true;
    }

    $stmt->bind_param('ss', $inicioNuevo, $finNuevo);
    $stmt->execute();

    return $stmt->get_result()->num_rows > 0;
}

function validarFechaHoraDisponible(mysqli $con, array $servicio, string $fechaHora): ?string
{
    $inicio = new DateTime($fechaHora);
    $ahora = new DateTime();

    if ($inicio <= $ahora) {
        return 'La fecha y hora no puede estar en el pasado.';
    }

    $horario = obtenerHorarioDia($con, $inicio->format('Y-m-d'));

    if (!$horario) {
        return 'No hay horario disponible para ese dia.';
    }

    $fecha = $inicio->format('Y-m-d');
    $inicioSalon = new DateTime($fecha . ' ' . $horario['horario_inicio']);
    $finSalon = new DateTime($fecha . ' ' . $horario['horario_fin']);
    $fin = new DateTime(calcularFinReserva($fechaHora, (int)$servicio['duracion_minutos']));

    if ($inicio < $inicioSalon || $fin > $finSalon) {
        return 'El servicio no cabe dentro del horario laboral.';
    }

    if (haySolapamientoReserva($con, $inicio->format('Y-m-d H:i:s'), $fin->format('Y-m-d H:i:s'))) {
        return 'Ese horario ya no esta disponible.';
    }

    return null;
}

function generarDisponibilidad(mysqli $con, array $servicio, string $fecha): array
{
    $horario = obtenerHorarioDia($con, $fecha);

    if (!$horario) {
        return [];
    }

    $slots = [];
    $inicio = new DateTime($fecha . ' ' . $horario['horario_inicio']);
    $finSalon = new DateTime($fecha . ' ' . $horario['horario_fin']);
    $ahora = new DateTime();

    while ($inicio < $finSalon) {
        $inicioSlot = clone $inicio;
        $finSlot = clone $inicioSlot;
        $finSlot->modify('+' . (int)$servicio['duracion_minutos'] . ' minutes');

        if ($finSlot <= $finSalon && $inicioSlot > $ahora) {
            $inicioSql = $inicioSlot->format('Y-m-d H:i:s');
            $finSql = $finSlot->format('Y-m-d H:i:s');

            if (!haySolapamientoReserva($con, $inicioSql, $finSql)) {
                $slots[] = [
                    'hora' => $inicioSlot->format('H:i'),
                    'fecha_hora' => $inicioSlot->format('Y-m-d\TH:i:s')
                ];
            }
        }

        $inicio->modify('+30 minutes');
    }

    return $slots;
}
?>
