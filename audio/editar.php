<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_permission('audio.editar');

$pdo = db();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare('SELECT * FROM audio WHERE id = ?');
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    flash_set('error', 'Ítem de audio no encontrado.');
    redirect('/audio');
}

$categorias = $pdo->query("SELECT id, nombre FROM categorias WHERE tipo = 'audio' ORDER BY nombre")->fetchAll();
$ubicaciones = $pdo->query('SELECT id, nombre FROM ubicaciones ORDER BY nombre')->fetchAll();
$errors = [];
$estadoAnterior = $item['estado'];
$asignadoAnterior = $item['asignado_a'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item = array_merge($item, [
        'categoria_id' => post_int('categoria_id'),
        'ubicacion_id' => post_int('ubicacion_id'),
        'codigo' => post_string('codigo'),
        'marca' => post_string('marca'),
        'modelo' => post_string('modelo'),
        'numero_serie' => post_string('numero_serie'),
        'estado' => post_string('estado', 'disponible'),
        'asignado_a' => post_string('asignado_a'),
        'notas' => post_string('notas'),
    ]);

    $estados = ['disponible', 'asignado', 'reparacion', 'baja'];

    if (!$item['categoria_id']) {
        $errors[] = 'La categoría es obligatoria.';
    }
    if ($item['codigo'] === '') {
        $errors[] = 'El código es obligatorio.';
    }
    if (!in_array($item['estado'], $estados, true)) {
        $errors[] = 'Estado inválido.';
    }
    if ($item['estado'] === 'asignado' && $item['asignado_a'] === '') {
        $errors[] = 'Indica a quién está asignado.';
    }
    if ($item['estado'] !== 'asignado') {
        $item['asignado_a'] = '';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'UPDATE audio
                 SET categoria_id = ?, ubicacion_id = ?, codigo = ?, marca = ?, modelo = ?,
                     numero_serie = ?, estado = ?, asignado_a = ?, notas = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $item['categoria_id'],
                $item['ubicacion_id'] ?: null,
                $item['codigo'],
                $item['marca'] ?: null,
                $item['modelo'] ?: null,
                $item['numero_serie'] ?: null,
                $item['estado'],
                $item['asignado_a'] ?: null,
                $item['notas'] ?: null,
                $id,
            ]);

            $tipoMov = 'cambio';
            $detalle = 'Datos actualizados';

            if ($item['estado'] !== $estadoAnterior || $item['asignado_a'] !== (string) $asignadoAnterior) {
                $tipoMov = match ($item['estado']) {
                    'asignado' => 'asignacion',
                    'disponible' => 'devolucion',
                    'reparacion' => 'reparacion',
                    'baja' => 'baja',
                    default => 'cambio',
                };

                $detalle = 'Estado: ' . estado_label($item['estado']);
                if ($item['asignado_a'] !== '') {
                    $detalle .= ' · Asignado a ' . $item['asignado_a'];
                }
            }

            $mov = $pdo->prepare('INSERT INTO movimientos_audio (audio_id, tipo, detalle) VALUES (?, ?, ?)');
            $mov->execute([$id, $tipoMov, $detalle]);

            $pdo->commit();
            flash_set('success', 'Ítem de audio actualizado.');
            redirect('/audio/ver?id=' . $id);
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ((int) $e->errorInfo[1] === 1062) {
                $errors[] = 'Ya existe un ítem con ese código.';
            } else {
                $errors[] = 'No se pudo actualizar el ítem.';
            }
        }
    }
}

render('audio/form', [
    'title' => 'Editar ítem de audio',
    'item' => $item,
    'categorias' => $categorias,
    'ubicaciones' => $ubicaciones,
    'errors' => $errors,
    'action' => '/audio/editar?id=' . $id,
    'isEdit' => true,
]);
