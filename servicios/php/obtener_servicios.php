<?php
// Devuelve los servicios en JSON (opcionalmente filtrados por tipo)
header('Content-Type: application/json; charset=utf-8');
require 'conexion.php';

$tipo = $_GET['tipo'] ?? '';

if ($tipo === 'estetica' || $tipo === 'peluqueria') {
    $stmt = $pdo->prepare('SELECT * FROM servicios WHERE tipoServicio = ? ORDER BY nombre');
    $stmt->execute([$tipo]);
} else {
    $stmt = $pdo->query('SELECT * FROM servicios ORDER BY nombre');
}

echo json_encode($stmt->fetchAll());
