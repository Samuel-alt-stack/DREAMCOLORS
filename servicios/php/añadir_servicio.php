<?php
// Inserta un nuevo servicio desde el formulario del backoffice
session_start();
require 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../backoffice.php');
    exit;
}

$nombre      = trim($_POST['nombre'] ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$precio      = $_POST['precio'] ?? '';
$duracion    = $_POST['duracion_minutos'] ?? '';
$tipo        = $_POST['tipoServicio'] ?? '';

// Validaciones básicas
$errores = [];
if ($nombre === '')                    $errores[] = 'El nombre es obligatorio.';
if (!is_numeric($precio) || $precio < 0) $errores[] = 'Precio inválido.';
if (!is_numeric($duracion) || $duracion <= 0) $errores[] = 'Duración inválida.';
if ($tipo !== 'estetica' && $tipo !== 'peluqueria') $errores[] = 'Categoría inválida.';

if (!empty($errores)) {
    $_SESSION['errores'] = $errores;
    header('Location: ../backoffice.php?accion=añadir');
    exit;
}

$stmt = $pdo->prepare('INSERT INTO servicios (nombre, descripcion, precio, duracion_minutos, tipoServicio) VALUES (?, ?, ?, ?, ?)');
$stmt->execute([$nombre, $descripcion, $precio, $duracion, $tipo]);

$_SESSION['exito'] = 'Servicio añadido correctamente.';
header('Location: ../backoffice.php');
exit;
