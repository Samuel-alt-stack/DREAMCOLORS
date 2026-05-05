<?php
// Conexión PDO a la base de datos dreamcolors
try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=dreamcolors;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Error de conexión con la base de datos.');
}
