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
        $prefijo = normalizar_prefijo(post_string('codigo_prefijo'));

        if ($nombre === '') {
            $errors[] = 'El nombre es obligatorio.';
        }
        if (!in_array($tipo, ['equipo', 'insumo', 'audio'], true)) {
            $errors[] = 'Tipo inválido.';
        }
        if (in_array($tipo, ['equipo', 'audio'], true) && $prefijo === '') {
            $prefijo = prefijo_desde_nombre($nombre);
        }
        if ($tipo === 'insumo') {
            $prefijo = '';
        }

        if (!$errors) {
            try {
                $stmt = $pdo->prepare('INSERT INTO categorias (nombre, tipo, codigo_prefijo) VALUES (?, ?, ?)');
                $stmt->execute([$nombre, $tipo, $prefijo !== '' ? $prefijo : null]);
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
        $prefijo = normalizar_prefijo(post_string('codigo_prefijo'));

        if ($nombre === '' || !in_array($tipo, ['equipo', 'insumo', 'audio'], true)) {
            $errors[] = 'Datos inválidos para actualizar.';
        } else {
            if (in_array($tipo, ['equipo', 'audio'], true) && $prefijo === '') {
                $prefijo = prefijo_desde_nombre($nombre);
            }
            if ($tipo === 'insumo') {
                $prefijo = '';
            }

            try {
                $stmt = $pdo->prepare('UPDATE categorias SET nombre = ?, tipo = ?, codigo_prefijo = ? WHERE id = ?');
                $stmt->execute([$nombre, $tipo, $prefijo !== '' ? $prefijo : null, $id]);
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
            flash_set('error', 'No se puede eliminar: hay equipos, audio o insumos asociados.');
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
