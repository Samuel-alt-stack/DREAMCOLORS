<?php
function obtenerTipoServicioPorCategoria(mysqli $con, string $categoria): ?array
{
    $categoria = strtolower(trim($categoria));

    if ($categoria === '') {
        return null;
    }

    $stmt = $con->prepare('SELECT id, categoria FROM tipo_servicios WHERE categoria = ? LIMIT 1');

    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('s', $categoria);
    $stmt->execute();
    $tipo = $stmt->get_result()->fetch_assoc();

    return $tipo ?: null;
}

function obtenerTipoServicioPorId(mysqli $con, int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    $stmt = $con->prepare('SELECT id, categoria FROM tipo_servicios WHERE id = ? LIMIT 1');

    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('i', $id);
    $stmt->execute();
    $tipo = $stmt->get_result()->fetch_assoc();

    return $tipo ?: null;
}

function resolverTipoServicio(mysqli $con, mixed $tipoServicio = null, mixed $categoria = null): ?array
{
    if ($tipoServicio !== null && $tipoServicio !== '') {
        if (is_numeric($tipoServicio)) {
            return obtenerTipoServicioPorId($con, (int)$tipoServicio);
        }

        return obtenerTipoServicioPorCategoria($con, (string)$tipoServicio);
    }

    if ($categoria !== null && $categoria !== '') {
        return obtenerTipoServicioPorCategoria($con, (string)$categoria);
    }

    return null;
}
?>
