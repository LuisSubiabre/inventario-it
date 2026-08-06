<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_permission('equipos.editar');

$pdo = db();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare('SELECT * FROM equipos WHERE id = ?');
$stmt->execute([$id]);
$equipo = $stmt->fetch();

if (!$equipo) {
    flash_set('error', 'Equipo no encontrado.');
    redirect('/equipos');
}

$categorias = $pdo->query("SELECT id, nombre FROM categorias WHERE tipo = 'equipo' ORDER BY nombre")->fetchAll();
$ubicaciones = $pdo->query('SELECT id, nombre FROM ubicaciones ORDER BY nombre')->fetchAll();
$errors = [];
$estadoAnterior = $equipo['estado'];
$asignadoAnterior = $equipo['asignado_a'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $equipo = array_merge($equipo, [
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

    if (!$equipo['categoria_id']) {
        $errors[] = 'La categoría es obligatoria.';
    }
    if ($equipo['codigo'] === '') {
        $errors[] = 'El código es obligatorio.';
    }
    if (!in_array($equipo['estado'], $estados, true)) {
        $errors[] = 'Estado inválido.';
    }
    if ($equipo['estado'] === 'asignado' && $equipo['asignado_a'] === '') {
        $errors[] = 'Indica a quién está asignado el equipo.';
    }
    if ($equipo['estado'] !== 'asignado') {
        $equipo['asignado_a'] = '';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'UPDATE equipos
                 SET categoria_id = ?, ubicacion_id = ?, codigo = ?, marca = ?, modelo = ?,
                     numero_serie = ?, estado = ?, asignado_a = ?, notas = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $equipo['categoria_id'],
                $equipo['ubicacion_id'] ?: null,
                $equipo['codigo'],
                $equipo['marca'] ?: null,
                $equipo['modelo'] ?: null,
                $equipo['numero_serie'] ?: null,
                $equipo['estado'],
                $equipo['asignado_a'] ?: null,
                $equipo['notas'] ?: null,
                $id,
            ]);

            $tipoMov = 'cambio';
            $detalle = 'Datos actualizados';

            if ($equipo['estado'] !== $estadoAnterior || $equipo['asignado_a'] !== (string) $asignadoAnterior) {
                $tipoMov = match ($equipo['estado']) {
                    'asignado' => 'asignacion',
                    'disponible' => 'devolucion',
                    'reparacion' => 'reparacion',
                    'baja' => 'baja',
                    default => 'cambio',
                };

                $detalle = 'Estado: ' . estado_label($equipo['estado']);
                if ($equipo['asignado_a'] !== '') {
                    $detalle .= ' · Asignado a ' . $equipo['asignado_a'];
                }
            }

            $mov = $pdo->prepare('INSERT INTO movimientos_equipo (equipo_id, tipo, detalle) VALUES (?, ?, ?)');
            $mov->execute([$id, $tipoMov, $detalle]);

            $pdo->commit();
            flash_set('success', 'Equipo actualizado.');
            redirect('/equipos/ver?id=' . $id);
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ((int) $e->errorInfo[1] === 1062) {
                $errors[] = 'Ya existe un equipo con ese código.';
            } else {
                $errors[] = 'No se pudo actualizar el equipo.';
            }
        }
    }
}

render('equipos/form', [
    'title' => 'Editar equipo',
    'equipo' => $equipo,
    'categorias' => $categorias,
    'ubicaciones' => $ubicaciones,
    'errors' => $errors,
    'action' => '/equipos/editar?id=' . $id,
    'isEdit' => true,
]);
