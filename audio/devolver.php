<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_permission('audio.devolver');

$pdo = db();
$id = isset($_GET['id']) ? (int) $_GET['id'] : post_int('id', 0);

$stmt = $pdo->prepare(
    "SELECT e.*, c.nombre AS categoria, u.nombre AS ubicacion
     FROM audio e
     JOIN categorias c ON c.id = e.categoria_id
     LEFT JOIN ubicaciones u ON u.id = e.ubicacion_id
     WHERE e.id = ?"
);
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    flash_set('error', 'Ítem de audio no encontrado.');
    redirect('/audio');
}

if ($item['estado'] !== 'asignado') {
    flash_set('info', 'Solo se pueden registrar devoluciones de ítems asignados.');
    redirect('/audio/ver?id=' . $id);
}

$errors = [];
$form = [
    'fecha' => date('Y-m-d'),
    'motivo' => 'cambio',
    'estado' => 'disponible',
    'detalle' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = [
        'fecha' => post_string('fecha', date('Y-m-d')),
        'motivo' => post_string('motivo'),
        'estado' => post_string('estado', 'disponible'),
        'detalle' => post_string('detalle'),
    ];

    $motivos = ['cambio', 'mal_estado'];
    $estadosPermitidos = ['disponible', 'reparacion', 'baja'];

    if ($form['fecha'] === '' || !strtotime($form['fecha'])) {
        $errors[] = 'Indica una fecha de devolución válida.';
    }
    if (!in_array($form['motivo'], $motivos, true)) {
        $errors[] = 'Selecciona un motivo de devolución.';
    }
    if (!in_array($form['estado'], $estadosPermitidos, true)) {
        $errors[] = 'Estado posterior inválido.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $asignadoAnterior = (string) ($item['asignado_a'] ?? '');

            $upd = $pdo->prepare(
                'UPDATE audio SET estado = ?, asignado_a = NULL WHERE id = ?'
            );
            $upd->execute([$form['estado'], $id]);

            $detalle = 'Devuelto por ' . ($asignadoAnterior !== '' ? $asignadoAnterior : 'usuario no indicado');
            $detalle .= ' · Motivo: ' . motivo_devolucion_label($form['motivo']);
            $detalle .= ' · Nuevo estado: ' . estado_label($form['estado']);
            if ($form['detalle'] !== '') {
                $detalle .= ' · ' . $form['detalle'];
            }

            $mov = $pdo->prepare(
                'INSERT INTO movimientos_audio (audio_id, tipo, detalle, fecha, motivo)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $mov->execute([
                $id,
                'devolucion',
                $detalle,
                $form['fecha'],
                $form['motivo'],
            ]);

            $pdo->commit();
            flash_set('success', 'Devolución registrada correctamente.');
            redirect('/audio/ver?id=' . $id);
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'No se pudo registrar la devolución.';
        }
    }
}

render('audio/devolver', [
    'title' => 'Devolver ítem de audio',
    'item' => $item,
    'form' => $form,
    'errors' => $errors,
]);
