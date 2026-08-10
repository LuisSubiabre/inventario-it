<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_permission('gimnasio.materiales');

$pdo = db();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_string('action');

    if ($action === 'create') {
        $nombre = post_string('nombre');
        $stock = max(0, (int) (post_int('stock', 0) ?? 0));
        $unidad = post_string('unidad', 'unidad') ?: 'unidad';
        $notas = post_string('notas');

        if ($nombre === '') {
            $errors[] = 'El nombre es obligatorio.';
        }

        if (!$errors) {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO gimnasio_materiales (nombre, stock, unidad, notas) VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$nombre, $stock, $unidad, $notas !== '' ? $notas : null]);
                flash_set('success', 'Material creado.');
                redirect('/gimnasio/materiales');
            } catch (PDOException $e) {
                $errors[] = 'Ya existe un material con ese nombre.';
            }
        }
    }

    if ($action === 'update') {
        $id = post_int('id', 0) ?? 0;
        $nombre = post_string('nombre');
        $stock = max(0, (int) (post_int('stock', 0) ?? 0));
        $unidad = post_string('unidad', 'unidad') ?: 'unidad';
        $activo = post_string('activo') === '1' ? 1 : 0;
        $notas = post_string('notas');

        if ($nombre === '' || $id <= 0) {
            $errors[] = 'Datos inválidos para actualizar.';
        } else {
            try {
                $stmt = $pdo->prepare(
                    'UPDATE gimnasio_materiales
                     SET nombre = ?, stock = ?, unidad = ?, activo = ?, notas = ?
                     WHERE id = ?'
                );
                $stmt->execute([$nombre, $stock, $unidad, $activo, $notas !== '' ? $notas : null, $id]);
                flash_set('success', 'Material actualizado.');
                redirect('/gimnasio/materiales');
            } catch (PDOException $e) {
                $errors[] = 'No se pudo actualizar (posible nombre duplicado).';
            }
        }
    }

    if ($action === 'delete') {
        $id = post_int('id', 0) ?? 0;
        try {
            $stmt = $pdo->prepare('DELETE FROM gimnasio_materiales WHERE id = ?');
            $stmt->execute([$id]);
            flash_set('success', 'Material eliminado.');
            redirect('/gimnasio/materiales');
        } catch (PDOException $e) {
            flash_set('error', 'No se puede eliminar: hay préstamos asociados a este material.');
            redirect('/gimnasio/materiales');
        }
    }
}

$materiales = $pdo->query(
    'SELECT * FROM gimnasio_materiales ORDER BY activo DESC, nombre ASC'
)->fetchAll();

render('gimnasio/materiales', [
    'title' => 'Materiales de gimnasio',
    'materiales' => $materiales,
    'errors' => $errors,
]);
