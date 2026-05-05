<?php
// Actualiza un servicio existente
session_start();
require 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../backoffice.php');
    exit;
}

$id          = (int)($_POST['id'] ?? 0);
$nombre      = trim($_POST['nombre'] ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$precio      = $_POST['precio'] ?? '';
$duracion    = $_POST['duracion_minutos'] ?? '';
$tipo        = $_POST['tipoServicio'] ?? '';

// Validaciones básicas
$errores = [];
if ($id <= 0)                           $errores[] = 'ID inválido.';
if ($nombre === '')                     $errores[] = 'El nombre es obligatorio.';
if (!is_numeric($precio) || $precio < 0)   $errores[] = 'Precio inválido.';
if (!is_numeric($duracion) || $duracion <= 0) $errores[] = 'Duración inválida.';
if ($tipo !== 'estetica' && $tipo !== 'peluqueria') $errores[] = 'Categoría inválida.';

if (!empty($errores)) {
    $_SESSION['errores'] = $errores;
    header("Location: ../backoffice.php?accion=editar&id=$id");
    exit;
}

$stmt = $pdo->prepare('UPDATE servicios SET nombre = ?, descripcion = ?, precio = ?, duracion_minutos = ?, tipoServicio = ? WHERE id = ?');
$stmt->execute([$nombre, $descripcion, $precio, $duracion, $tipo, $id]);

$_SESSION['exito'] = 'Servicio modificado correctamente.';
header('Location: ../backoffice.php');
exit;
