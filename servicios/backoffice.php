<?php
// Panel de administración de servicios
session_start();
require 'php/conexion.php';

$accion = $_GET['accion'] ?? 'lista';
$id_editar = (int)($_GET['id'] ?? 0);

// Obtener todos los servicios
$servicios = $pdo->query('SELECT * FROM servicios ORDER BY id ASC')->fetchAll();

// Si estamos editando, obtener ese servicio
$servicio_editar = null;
if ($accion === 'editar' && $id_editar > 0) {
    $stmt = $pdo->prepare('SELECT * FROM servicios WHERE id = ?');
    $stmt->execute([$id_editar]);
    $servicio_editar = $stmt->fetch();
}

// Mensajes de sesión
$errores = $_SESSION['errores'] ?? [];
$exito   = $_SESSION['exito'] ?? '';
unset($_SESSION['errores'], $_SESSION['exito']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Gestión – DreamColors</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', sans-serif; background: #f5f3ef; color: #333; }

        header {
            background: #1a1a2e;
            color: #d4af37;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        header h1 { font-size: 1.2rem; letter-spacing: 2px; }
        header a { color: #d4af37; text-decoration: none; font-size: .85rem; }

        main { max-width: 960px; margin: 2rem auto; padding: 0 1rem; }

        .alerta { padding: .8rem 1rem; border-radius: 6px; margin-bottom: 1rem; font-size: .9rem; }
        .alerta-exito { background: #d4edda; color: #155724; }
        .alerta-error { background: #f8d7da; color: #721c24; }
        .alerta ul { margin-left: 1.2rem; }

        .barra { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .barra h2 { font-size: 1.2rem; }

        .btn {
            display: inline-block;
            padding: .5rem 1rem;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-size: .85rem;
            font-family: inherit;
            text-decoration: none;
        }
        .btn-gold { background: #d4af37; color: #1a1a2e; font-weight: 700; }
        .btn-gris { background: #ddd; color: #333; }
        .btn-rojo { background: #dc3545; color: #fff; }

        /* Tabla */
        table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 6px rgba(0,0,0,.08); }
        thead th { background: #1a1a2e; color: #d4af37; padding: .7rem .8rem; text-align: left; font-size: .8rem; text-transform: uppercase; }
        tbody td { padding: .65rem .8rem; font-size: .85rem; border-bottom: 1px solid #eee; }
        tbody tr:hover { background: #f9f7f2; }

        .badge { padding: .2rem .5rem; border-radius: 10px; font-size: .7rem; font-weight: 700; }
        .badge-estetica { background: #fce4ec; color: #880e4f; }
        .badge-peluqueria { background: #e8eaf6; color: #283593; }

        .acciones { display: flex; gap: .4rem; }

        /* Formulario */
        .form-card { background: #fff; border-radius: 8px; padding: 1.5rem; box-shadow: 0 1px 6px rgba(0,0,0,.08); max-width: 600px; margin-bottom: 2rem; }
        .form-card h3 { margin-bottom: 1rem; font-size: 1.1rem; }
        .campo { margin-bottom: 1rem; }
        .campo label { display: block; font-size: .8rem; font-weight: 600; color: #555; margin-bottom: .3rem; }
        .campo input, .campo select, .campo textarea {
            width: 100%; padding: .5rem .7rem; border: 1px solid #ccc; border-radius: 5px; font-size: .9rem; font-family: inherit;
        }
        .campo textarea { resize: vertical; min-height: 70px; }
        .campo input:focus, .campo select:focus, .campo textarea:focus { outline: none; border-color: #d4af37; }
        .fila { display: flex; gap: 1rem; }
        .fila .campo { flex: 1; }
        .form-btns { margin-top: 1rem; display: flex; gap: .5rem; }

        @media (max-width: 600px) {
            .fila { flex-direction: column; gap: 0; }
        }
    </style>
</head>
<body>

<header>
    <h1>DREAMCOLORS – Panel</h1>
    <a href="formulario.html">← Ver tienda</a>
</header>

<main>

    <?php if ($exito): ?>
        <div class="alerta alerta-exito"><?= htmlspecialchars($exito) ?></div>
    <?php endif; ?>
    <?php if ($errores): ?>
        <div class="alerta alerta-error">
            <ul><?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>


    <?php if ($accion === 'añadir'): ?>
    <!-- FORMULARIO AÑADIR -->
    <div class="form-card">
        <h3>Añadir nuevo servicio</h3>
        <form method="post" action="php/añadir_servicio.php">
            <div class="fila">
                <div class="campo">
                    <label>Nombre</label>
                    <input type="text" name="nombre" required>
                </div>
                <div class="campo">
                    <label>Categoría</label>
                    <select name="tipoServicio" required>
                        <option value="">-- Seleccionar --</option>
                        <option value="peluqueria">Peluquería</option>
                        <option value="estetica">Estética</option>
                    </select>
                </div>
            </div>
            <div class="fila">
                <div class="campo">
                    <label>Precio (€)</label>
                    <input type="number" name="precio" required min="0" step="0.01">
                </div>
                <div class="campo">
                    <label>Duración (min)</label>
                    <input type="number" name="duracion_minutos" required min="1">
                </div>
            </div>
            <div class="campo">
                <label>Descripción</label>
                <textarea name="descripcion"></textarea>
            </div>
            <div class="form-btns">
                <button type="submit" class="btn btn-gold">Guardar</button>
                <a href="backoffice.php" class="btn btn-gris">Cancelar</a>
            </div>
        </form>
    </div>


    <?php elseif ($accion === 'editar' && $servicio_editar): ?>
    <!-- FORMULARIO EDITAR -->
    <div class="form-card">
        <h3>Editar: <?= htmlspecialchars($servicio_editar['nombre']) ?></h3>
        <form method="post" action="php/modificar_servicio.php">
            <input type="hidden" name="id" value="<?= (int)$servicio_editar['id'] ?>">
            <div class="fila">
                <div class="campo">
                    <label>Nombre</label>
                    <input type="text" name="nombre" required value="<?= htmlspecialchars($servicio_editar['nombre']) ?>">
                </div>
                <div class="campo">
                    <label>Categoría</label>
                    <select name="tipoServicio" required>
                        <option value="peluqueria" <?= $servicio_editar['tipoServicio'] === 'peluqueria' ? 'selected' : '' ?>>Peluquería</option>
                        <option value="estetica" <?= $servicio_editar['tipoServicio'] === 'estetica' ? 'selected' : '' ?>>Estética</option>
                    </select>
                </div>
            </div>
            <div class="fila">
                <div class="campo">
                    <label>Precio (€)</label>
                    <input type="number" name="precio" required min="0" step="0.01" value="<?= $servicio_editar['precio'] ?>">
                </div>
                <div class="campo">
                    <label>Duración (min)</label>
                    <input type="number" name="duracion_minutos" required min="1" value="<?= $servicio_editar['duracion_minutos'] ?>">
                </div>
            </div>
            <div class="campo">
                <label>Descripción</label>
                <textarea name="descripcion"><?= htmlspecialchars($servicio_editar['descripcion'] ?? '') ?></textarea>
            </div>
            <div class="form-btns">
                <button type="submit" class="btn btn-gold">Guardar cambios</button>
                <a href="backoffice.php" class="btn btn-gris">Cancelar</a>
            </div>
        </form>
    </div>


    <?php else: ?>
    <!-- TABLA DE SERVICIOS -->
    <div class="barra">
        <h2>Servicios (<?= count($servicios) ?>)</h2>
        <a href="backoffice.php?accion=añadir" class="btn btn-gold">+ Añadir servicio</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Descripción</th>
                <th>Precio</th>
                <th>Duración</th>
                <th>Categoría</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($servicios)): ?>
            <tr><td colspan="7" style="text-align:center; padding:2rem; color:#999;">No hay servicios. <a href="backoffice.php?accion=añadir">Añadir el primero</a>.</td></tr>
        <?php else: ?>
            <?php foreach ($servicios as $s): ?>
            <tr>
                <td><?= $s['id'] ?></td>
                <td><?= htmlspecialchars($s['nombre']) ?></td>
                <td><?= htmlspecialchars(mb_strimwidth($s['descripcion'] ?? '', 0, 50, '…')) ?></td>
                <td><?= number_format($s['precio'], 2, ',', '.') ?> €</td>
                <td><?= $s['duracion_minutos'] ?> min</td>
                <td><span class="badge badge-<?= $s['tipoServicio'] ?>"><?= $s['tipoServicio'] === 'peluqueria' ? 'Peluquería' : 'Estética' ?></span></td>
                <td class="acciones">
                    <a href="backoffice.php?accion=editar&id=<?= $s['id'] ?>" class="btn btn-gris">Editar</a>
                    <form method="post" action="php/borrar_servicio.php" style="display:inline"
                          onsubmit="return confirm('¿Seguro que quieres eliminar «<?= htmlspecialchars(addslashes($s['nombre'])) ?>»?')">
                        <input type="hidden" name="id" value="<?= $s['id'] ?>">
                        <button type="submit" class="btn btn-rojo">Borrar</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    <?php endif; ?>

</main>
</body>
</html>
