<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/conexion.php';

$menu = [];

$tipos = $con->query("SELECT categoria FROM tipo_servicios WHERE categoria IN ('peluqueria', 'estetica') ORDER BY FIELD(categoria, 'peluqueria', 'estetica')");

if ($tipos) {
    while ($tipo = $tipos->fetch_assoc()) {
        $categoria = $tipo['categoria'];

        $menu[] = [
            'label' => ucfirst($categoria),
            'slug' => $categoria,
            'href' => $categoria . '.html'
        ];
    }
}

$promociones = $con->query('SELECT COUNT(*) AS total FROM promociones');
$totalPromociones = $promociones ? (int)$promociones->fetch_assoc()['total'] : 0;

if ($totalPromociones > 0) {
    $menu[] = [
        'label' => 'Promociones',
        'slug' => 'promociones',
        'href' => 'promociones.html'
    ];
}

$bonos = $con->query('SELECT COUNT(*) AS total FROM bonos');
$totalBonos = $bonos ? (int)$bonos->fetch_assoc()['total'] : 0;

if ($totalBonos > 0) {
    $menu[] = [
        'label' => 'Bonos',
        'slug' => 'bonos',
        'href' => 'bonos.html'
    ];
}

echo json_encode($menu);
?>
