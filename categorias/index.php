<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$pdo = db();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_permission('categorias.gestionar');
    $action = post_string('action');

    if ($action === 'create') {
        $nombre = post_string('nombre');
        $tipo = post_string('tipo');

        if ($nombre === '') {
            $errors[] = 'El nombre es obligatorio.';
        }
        if (!in_array($tipo, ['equipo', 'insumo'], true)) {
            $errors[] = 'Tipo inválido.';
        }

        if (!$errors) {
            try {
                $stmt = $pdo->prepare('INSERT INTO categorias (nombre, tipo) VALUES (?, ?)');
                $stmt->execute([$nombre, $tipo]);
                flash_set('success', 'Categoría creada.');
                redirect('/categorias');
            } catch (PDOException $e) {
                $errors[] = 'Ya existe una categoría con ese nombre y tipo.';
            }
        }
    }

    if ($action === 'update') {
        $id = post_int('id', 0);
        $nombre = post_string('nombre');
        $tipo = post_string('tipo');

        if ($nombre === '' || !in_array($tipo, ['equipo', 'insumo'], true)) {
            $errors[] = 'Datos inválidos para actualizar.';
        } else {
            try {
                $stmt = $pdo->prepare('UPDATE categorias SET nombre = ?, tipo = ? WHERE id = ?');
                $stmt->execute([$nombre, $tipo, $id]);
                flash_set('success', 'Categoría actualizada.');
                redirect('/categorias');
            } catch (PDOException $e) {
                $errors[] = 'No se pudo actualizar (posible duplicado).';
            }
        }
    }

    if ($action === 'delete') {
        $id = post_int('id', 0);
        try {
            $stmt = $pdo->prepare('DELETE FROM categorias WHERE id = ?');
            $stmt->execute([$id]);
            flash_set('success', 'Categoría eliminada.');
            redirect('/categorias');
        } catch (PDOException $e) {
            flash_set('error', 'No se puede eliminar: hay equipos o insumos asociados.');
            redirect('/categorias');
        }
    }
}

$categorias = $pdo->query('SELECT * FROM categorias ORDER BY tipo, nombre')->fetchAll();

render('categorias/index', [
    'title' => 'Categorías',
    'categorias' => $categorias,
    'errors' => $errors,
]);
