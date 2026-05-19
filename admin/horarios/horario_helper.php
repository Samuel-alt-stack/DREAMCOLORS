<?php
function normalizarHoraHorario(?string $hora): ?string
{
    if (!$hora) {
        return null;
    }

    $hora = trim($hora);

    if (preg_match('/^\d{2}:\d{2}$/', $hora)) {
        $hora .= ':00';
    }

    if (!preg_match('/^\d{2}:\d{2}:\d{2}$/', $hora)) {
        return null;
    }

    [$h, $m, $s] = array_map('intval', explode(':', $hora));

    if ($h < 0 || $h > 23 || $m < 0 || $m > 59 || $s < 0 || $s > 59) {
        return null;
    }

    return sprintf('%02d:%02d:%02d', $h, $m, $s);
}

function esDiaHorarioValido(?string $dia): bool
{
    return in_array($dia, ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'], true);
}

function validarRangoHorario(?string $inicio, ?string $fin): array
{
    $horarioInicio = normalizarHoraHorario($inicio);
    $horarioFin = normalizarHoraHorario($fin);

    if (!$horarioInicio || !$horarioFin) {
        return [null, null, 'Las horas deben tener formato HH:mm o HH:mm:ss.'];
    }

    if ($horarioInicio >= $horarioFin) {
        return [null, null, 'La hora de apertura debe ser menor que la hora de cierre.'];
    }

    return [$horarioInicio, $horarioFin, null];
}
?>
