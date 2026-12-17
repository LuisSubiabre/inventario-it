<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

if (!can_any(['gimnasio.editar', 'gimnasio.prestar'])) {
    require_permission('gimnasio.editar');
}

$pdo = db();
ensure_gimnasio_prestamo_datetime($pdo);
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$errors = [];

$stmt = $pdo->prepare('SELECT * FROM gimnasio_prestamos WHERE id = ?');
$stmt->execute([$id]);
$prestamo = $stmt->fetch();

if (!$prestamo || !empty($prestamo['eliminado_at'])) {
    flash_set('error', 'Préstamo no encontrado o eliminado.');
    redirect('/gimnasio');
}

$itemsStmt = $pdo->prepare(
    'SELECT i.*, m.nombre AS material, m.unidad, m.stock
     FROM gimnasio_prestamo_items i
     JOIN gimnasio_materiales m ON m.id = i.material_id
     WHERE i.prestamo_id = ?
     ORDER BY m.nombre ASC'
);
$itemsStmt->execute([$id]);
$items = $itemsStmt->fetchAll();

$materiales = $pdo->query(
    'SELECT * FROM gimnasio_materiales WHERE activo = 1 ORDER BY nombre ASC'
)->fetchAll();

$itemsByMaterial = [];
foreach ($items as $item) {
    $itemsByMaterial[(int) $item['material_id']] = $item;
}

$form = [
    'funcionario_nombre' => (string) $prestamo['funcionario_nombre'],
    'funcionario_rut' => (string) ($prestamo['funcionario_rut'] ?? ''),
    'fecha' => '',
    'hora' => '',
    'notas' => (string) ($prestamo['notas'] ?? ''),
    'cantidades' => [],
];

try {
    $dt = new DateTimeImmutable((string) $prestamo['fecha_prestamo'], app_timezone());
    $form['fecha'] = $dt->format('Y-m-d');
    $form['hora'] = $dt->format('H:i');
} catch (Exception $e) {
    $form['fecha'] = now_app('Y-m-d');
    $form['hora'] = now_app('H:i');
}

foreach ($materiales as $mat) {
    $mid = (int) $mat['id'];
    $form['cantidades'][$mid] = isset($itemsByMaterial[$mid])
        ? (int) $itemsByMaterial[$mid]['cantidad']
        : 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['funcionario_nombre'] = post_string('funcionario_nombre');
    $form['funcionario_rut'] = post_string('funcionario_rut');
    $form['fecha'] = post_string('fecha', $form['fecha']);
    $form['hora'] = post_string('hora', $form['hora']);
    $form['notas'] = post_string('notas');

    $hora = $form['hora'];
    if (preg_match('/^\d{2}:\d{2}$/', $hora)) {
        $hora .= ':00';
    }
    $fechaNormalizada = normalize_datetime_local($form['fecha'] . ' ' . $hora);

    $cantidadesRaw = $_POST['cantidad'] ?? [];
    if (!is_array($cantidadesRaw)) {
        $cantidadesRaw = [];
    }

    $cambios = [];
    $cambiosTexto = [];

    if ($form['funcionario_nombre'] === '') {
        $errors[] = 'Indica el nombre del funcionario.';
    }
    if ($fechaNormalizada === null) {
        $errors[] = 'La fecha y hora no son válidas.';
    }

    foreach ($materiales as $mat) {
        $mid = (int) $mat['id'];
        $nueva = isset($cantidadesRaw[$mid]) ? (int) $cantidadesRaw[$mid] : 0;
        if ($nueva < 0) {
            $nueva = 0;
        }
        $form['cantidades'][$mid] = $nueva;

        $actual = $itemsByMaterial[$mid] ?? null;
        $cantidadActual = $actual ? (int) $actual['cantidad'] : 0;
        $devuelta = $actual ? (int) $actual['cantidad_devuelta'] : 0;

        if ($nueva === $cantidadActual) {
            continue;
        }

        if ($nueva < $devuelta) {
            $errors[] = '«' . $mat['nombre'] . '»: no puede ser menor a lo ya devuelto (' . $devuelta . ').';
            continue;
        }

        $delta = $nueva - $cantidadActual; // positivo = sacar más stock
        $stockDisponible = (int) $mat['stock'];
        if ($delta > 0 && $delta > $stockDisponible) {
            $errors[] = 'Stock insuficiente de «' . $mat['nombre'] . '» para subir a ' . $nueva
                . ' (disponible: ' . $stockDisponible . ').';
            continue;
        }

        $cambios[] = [
            'material' => $mat,
            'item' => $actual,
            'cantidad_actual' => $cantidadActual,
            'cantidad_nueva' => $nueva,
            'devuelta' => $devuelta,
            'delta' => $delta,
        ];
        $cambiosTexto[] = $mat['nombre'] . ': ' . $cantidadActual . ' → ' . $nueva;
    }

    $huboCambioCabecera = $form['funcionario_nombre'] !== (string) $prestamo['funcionario_nombre']
        || $form['funcionario_rut'] !== (string) ($prestamo['funcionario_rut'] ?? '')
        || $form['notas'] !== (string) ($prestamo['notas'] ?? '')
        || ($fechaNormalizada !== null && $fechaNormalizada !== (string) $prestamo['fecha_prestamo']
            && $fechaNormalizada !== substr((string) $prestamo['fecha_prestamo'], 0, 19));

    if (!$errors && !$cambios && !$huboCambioCabecera) {
        $errors[] = 'No hay cambios para guardar.';
    }

    // Debe quedar al menos un material con cantidad > 0
    $totalNuevo = 0;
    foreach ($form['cantidades'] as $q) {
        $totalNuevo += (int) $q;
    }
    if (!$errors && $totalNuevo <= 0) {
        $errors[] = 'El préstamo debe tener al menos un material con cantidad mayor a 0.';
    }

    if (!$errors && $fechaNormalizada !== null) {
        try {
            $pdo->beginTransaction();

            $updPrestamo = $pdo->prepare(
                'UPDATE gimnasio_prestamos
                 SET funcionario_nombre = ?, funcionario_rut = ?, fecha_prestamo = ?, notas = ?
                 WHERE id = ? AND eliminado_at IS NULL'
            );
            $updPrestamo->execute([
                $form['funcionario_nombre'],
                $form['funcionario_rut'] !== '' ? $form['funcionario_rut'] : null,
                $fechaNormalizada,
                $form['notas'] !== '' ? $form['notas'] : null,
                $id,
            ]);

            $updItem = $pdo->prepare(
                'UPDATE gimnasio_prestamo_items SET cantidad = ? WHERE id = ? AND prestamo_id = ?'
            );
            $insItem = $pdo->prepare(
                'INSERT INTO gimnasio_prestamo_items (prestamo_id, material_id, cantidad, cantidad_devuelta)
                 VALUES (?, ?, ?, 0)'
            );
            $delItem = $pdo->prepare(
                'DELETE FROM gimnasio_prestamo_items WHERE id = ? AND prestamo_id = ? AND cantidad_devuelta = 0'
            );
            $stockStmt = $pdo->prepare(
                'UPDATE gimnasio_materiales SET stock = stock + ? WHERE id = ? AND stock + ? >= 0'
            );

            foreach ($cambios as $cambio) {
                $mid = (int) $cambio['material']['id'];
                $delta = (int) $cambio['delta'];
                $nueva = (int) $cambio['cantidad_nueva'];
                $item = $cambio['item'];

                // delta > 0: baja stock; delta < 0: sube stock
                if ($delta !== 0) {
                    $stockChange = -$delta;
                    $stockStmt->execute([$stockChange, $mid, $stockChange]);
                    if ($stockStmt->rowCount() !== 1) {
                        throw new RuntimeException('No se pudo ajustar el stock de «' . $cambio['material']['nombre'] . '».');
                    }
                }

                if ($item && $nueva === 0 && (int) $cambio['devuelta'] === 0) {
                    $delItem->execute([(int) $item['id'], $id]);
                } elseif ($item) {
                    $updItem->execute([$nueva, (int) $item['id'], $id]);
                } elseif ($nueva > 0) {
                    $insItem->execute([$id, $mid, $nueva]);
                }
            }

            $check = $pdo->prepare(
                'SELECT
                    COALESCE(SUM(cantidad - cantidad_devuelta), 0) AS pendientes,
                    COALESCE(SUM(cantidad_devuelta), 0) AS devueltos,
                    COALESCE(SUM(cantidad), 0) AS prestados
                 FROM gimnasio_prestamo_items
                 WHERE prestamo_id = ?'
            );
            $check->execute([$id]);
            $totales = $check->fetch() ?: ['pendientes' => 0, 'devueltos' => 0, 'prestados' => 0];
            $pendientes = (int) $totales['pendientes'];
            $devueltos = (int) $totales['devueltos'];
            $prestados = (int) $totales['prestados'];

            if ($prestados <= 0) {
                throw new RuntimeException('El préstamo quedó sin materiales.');
            }

            $nuevoEstado = 'activo';
            if ($pendientes === 0) {
                $nuevoEstado = 'devuelto';
            } elseif ($devueltos > 0) {
                $nuevoEstado = 'parcial';
            }
            $pdo->prepare('UPDATE gimnasio_prestamos SET estado = ? WHERE id = ?')->execute([$nuevoEstado, $id]);

            $detalle = 'Corrección préstamo #' . $id
                . ' · ' . $form['funcionario_nombre']
                . ' · ' . format_datetime($fechaNormalizada);
            if ($cambiosTexto) {
                $detalle .= ' · Cantidades: ' . implode(', ', $cambiosTexto);
            }
            if ($huboCambioCabecera) {
                $detalle .= ' · Datos del préstamo actualizados';
            }
            gimnasio_registrar_auditoria($pdo, 'edicion', $id, $detalle);

            $pdo->commit();
            flash_set('success', 'Préstamo actualizado.');
            redirect('/gimnasio/ver?id=' . $id);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e->getMessage() !== '' ? $e->getMessage() : 'No se pudo guardar la corrección.';
        }
    }
}

render('gimnasio/editar', [
    'title' => 'Editar préstamo #' . $id,
    'prestamo' => $prestamo,
    'materiales' => $materiales,
    'itemsByMaterial' => $itemsByMaterial,
    'form' => $form,
    'errors' => $errors,
]);
