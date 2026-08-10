<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_permission('gimnasio.prestar');

$pdo = db();
ensure_gimnasio_prestamo_datetime($pdo);
$errors = [];

$materiales = $pdo->query(
    'SELECT * FROM gimnasio_materiales WHERE activo = 1 ORDER BY nombre ASC'
)->fetchAll();

$form = [
    'funcionario_nombre' => '',
    'funcionario_rut' => '',
    'fecha' => now_app('Y-m-d'),
    'hora' => now_app('H:i'),
    'notas' => '',
    'cantidades' => [],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['funcionario_nombre'] = post_string('funcionario_nombre');
    $form['funcionario_rut'] = post_string('funcionario_rut');
    $form['fecha'] = post_string('fecha', now_app('Y-m-d'));
    $form['hora'] = post_string('hora', now_app('H:i'));
    $form['notas'] = post_string('notas');

    // Acepta "HH:MM" o "HH:MM:SS"
    $hora = $form['hora'];
    if (preg_match('/^\d{2}:\d{2}$/', $hora)) {
        $hora .= ':00';
    }
    $fechaNormalizada = normalize_datetime_local($form['fecha'] . ' ' . $hora);

    $cantidadesRaw = $_POST['cantidad'] ?? [];
    if (!is_array($cantidadesRaw)) {
        $cantidadesRaw = [];
    }

    $lineas = [];
    foreach ($materiales as $mat) {
        $mid = (int) $mat['id'];
        $qty = isset($cantidadesRaw[$mid]) ? (int) $cantidadesRaw[$mid] : 0;
        $form['cantidades'][$mid] = $qty > 0 ? $qty : '';
        if ($qty > 0) {
            $lineas[] = [
                'material' => $mat,
                'cantidad' => $qty,
            ];
        }
    }

    if ($form['funcionario_nombre'] === '') {
        $errors[] = 'Indica el nombre del funcionario.';
    }
    if ($fechaNormalizada === null) {
        $errors[] = 'La fecha y hora de préstamo no son válidas.';
    }
    if (!$lineas) {
        $errors[] = 'Indica al menos un material con cantidad.';
    }

    foreach ($lineas as $linea) {
        $stock = (int) $linea['material']['stock'];
        if ($linea['cantidad'] > $stock) {
            $errors[] = 'Stock insuficiente de «' . $linea['material']['nombre'] . '» (disponible: ' . $stock . ').';
        }
    }

    if (!$errors && $fechaNormalizada !== null) {
        try {
            $pdo->beginTransaction();

            $ins = $pdo->prepare(
                'INSERT INTO gimnasio_prestamos (funcionario_nombre, funcionario_rut, fecha_prestamo, estado, notas)
                 VALUES (?, ?, ?, \'activo\', ?)'
            );
            $ins->execute([
                $form['funcionario_nombre'],
                $form['funcionario_rut'] !== '' ? $form['funcionario_rut'] : null,
                $fechaNormalizada,
                $form['notas'] !== '' ? $form['notas'] : null,
            ]);
            $prestamoId = (int) $pdo->lastInsertId();

            $itemStmt = $pdo->prepare(
                'INSERT INTO gimnasio_prestamo_items (prestamo_id, material_id, cantidad, cantidad_devuelta)
                 VALUES (?, ?, ?, 0)'
            );
            $stockStmt = $pdo->prepare(
                'UPDATE gimnasio_materiales SET stock = stock - ? WHERE id = ? AND stock >= ?'
            );

            foreach ($lineas as $linea) {
                $mid = (int) $linea['material']['id'];
                $qty = (int) $linea['cantidad'];
                $itemStmt->execute([$prestamoId, $mid, $qty]);
                $stockStmt->execute([$qty, $mid, $qty]);
                if ($stockStmt->rowCount() !== 1) {
                    throw new RuntimeException('Stock insuficiente al descontar «' . $linea['material']['nombre'] . '».');
                }
            }

            $pdo->commit();
            flash_set('success', 'Préstamo registrado.');
            redirect('/gimnasio/ver?id=' . $prestamoId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e->getMessage() !== '' ? $e->getMessage() : 'No se pudo registrar el préstamo.';
        }
    }
}

render('gimnasio/prestar', [
    'title' => 'Nuevo préstamo',
    'materiales' => $materiales,
    'form' => $form,
    'errors' => $errors,
]);
