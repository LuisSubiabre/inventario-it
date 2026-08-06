<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$pdo = db();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_permission('ubicaciones.gestionar');
    $action = post_string('action');

    if ($action === 'create') {
        $nombre = post_string('nombre');
        if ($nombre === '') {
            $errors[] = 'El nombre es obligatorio.';
        } else {
            try {
                $stmt = $pdo->prepare('INSERT INTO ubicaciones (nombre) VALUES (?)');
                $stmt->execute([$nombre]);
                flash_set('success', 'Ubicación creada.');
                redirect('/ubicaciones');
            } catch (PDOException $e) {
                $errors[] = 'Ya existe una ubicación con ese nombre.';
            }
        }
    }

    if ($action === 'update') {
        $id = post_int('id', 0);
        $nombre = post_string('nombre');
        if ($nombre === '') {
            $errors[] = 'El nombre es obligatorio.';
        } else {
            try {
                $stmt = $pdo->prepare('UPDATE ubicaciones SET nombre = ? WHERE id = ?');
                $stmt->execute([$nombre, $id]);
                flash_set('success', 'Ubicación actualizada.');
                redirect('/ubicaciones');
            } catch (PDOException $e) {
                $errors[] = 'No se pudo actualizar (posible duplicado).';
            }
        }
    }

    if ($action === 'delete') {
        $id = post_int('id', 0);
        $stmt = $pdo->prepare('DELETE FROM ubicaciones WHERE id = ?');
        $stmt->execute([$id]);
        flash_set('success', 'Ubicación eliminada.');
        redirect('/ubicaciones');
    }
}

$ubicaciones = $pdo->query('SELECT * FROM ubicaciones ORDER BY nombre')->fetchAll();

render('ubicaciones/index', [
    'title' => 'Ubicaciones',
    'ubicaciones' => $ubicaciones,
    'errors' => $errors,
]);
