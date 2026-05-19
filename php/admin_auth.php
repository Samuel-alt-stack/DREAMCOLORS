<?php
function requireAdminJson(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['mensaje' => 'No autorizado.']);
        exit;
    }
}
?>
