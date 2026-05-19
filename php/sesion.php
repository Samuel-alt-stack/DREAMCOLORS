<?php
session_start();
header('Content-Type: application/json');

$usuario = $_SESSION['usuario'] ?? null;

echo json_encode([
    'autenticado' => $usuario !== null,
    'usuario' => $usuario
]);
?>
