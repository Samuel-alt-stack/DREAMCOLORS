<?php
// Elimina un servicio por su ID
session_start();
require 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../backoffice.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);

if ($id <= 0) {
    $_SESSION['errores'] = ['ID de servicio inválido.'];
    header('Location: ../backoffice.php');
    exit;
}

$stmt = $pdo->prepare('DELETE FROM servicios WHERE id = ?');
$stmt->execute([$id]);

$_SESSION['exito'] = 'Servicio eliminado.';
header('Location: ../backoffice.php');
exit;
