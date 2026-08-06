<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_permission('equipos.crear');

$pdo = db();
$categorias = $pdo->query(
    "SELECT id, nombre, codigo_prefijo FROM categorias WHERE tipo = 'equipo' ORDER BY nombre"
)->fetchAll();
$ubicaciones = $pdo->query('SELECT id, nombre FROM ubicaciones ORDER BY nombre')->fetchAll();
$errors = [];

$proximosCodigos = [];
foreach ($categorias as $cat) {
    $prefijo = categoria_prefijo($cat['codigo_prefijo'] ?? null, (string) $cat['nombre']);
    $like = $prefijo . '-%';
    $maxStmt = $pdo->prepare(
        "SELECT codigo FROM equipos
         WHERE codigo LIKE ?
         ORDER BY CAST(SUBSTRING_INDEX(codigo, '-', -1) AS UNSIGNED) DESC
         LIMIT 1"
    );
    $maxStmt->execute([$like]);
    $ultimo = $maxStmt->fetchColumn();
    $siguiente = 1;
    if (is_string($ultimo) && preg_match('/-(\d+)$/', $ultimo, $m)) {
        $siguiente = ((int) $m[1]) + 1;
    }
    $proximosCodigos[(int) $cat['id']] = sprintf('%s-%03d', $prefijo, $siguiente);
}

$equipo = [
    'categoria_id' => '',
    'ubicacion_id' => '',
    'codigo' => '',
    'marca' => '',
    'modelo' => '',
    'numero_serie' => '',
    'estado' => 'disponible',
    'asignado_a' => '',
    'notas' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $equipo = [
        'categoria_id' => post_int('categoria_id'),
        'ubicacion_id' => post_int('ubicacion_id'),
        'codigo' => '',
        'marca' => post_string('marca'),
        'modelo' => post_string('modelo'),
        'numero_serie' => post_string('numero_serie'),
        'estado' => post_string('estado', 'disponible'),
        'asignado_a' => post_string('asignado_a'),
        'notas' => post_string('notas'),
    ];

    $estados = ['disponible', 'asignado', 'reparacion', 'baja'];

    if (!$equipo['categoria_id']) {
        $errors[] = 'La categoría es obligatoria.';
    }
    if (!in_array($equipo['estado'], $estados, true)) {
        $errors[] = 'Estado inválido.';
    }
    if ($equipo['estado'] === 'asignado' && $equipo['asignado_a'] === '') {
        $errors[] = 'Indica a quién está asignado el equipo.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $equipo['codigo'] = siguiente_codigo_equipo($pdo, (int) $equipo['categoria_id']);

            $stmt = $pdo->prepare(
                'INSERT INTO equipos (categoria_id, ubicacion_id, codigo, marca, modelo, numero_serie, estado, asignado_a, notas)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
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
            ]);

            $equipoId = (int) $pdo->lastInsertId();
            $detalle = 'Alta de equipo con código ' . $equipo['codigo'];
            if ($equipo['estado'] === 'asignado') {
                $detalle .= ' asignado a ' . $equipo['asignado_a'];
            }

            $mov = $pdo->prepare('INSERT INTO movimientos_equipo (equipo_id, tipo, detalle) VALUES (?, ?, ?)');
            $mov->execute([$equipoId, 'alta', $detalle]);

            $pdo->commit();
            flash_set('success', 'Equipo creado con código ' . $equipo['codigo'] . '.');
            redirect('/equipos/ver?id=' . $equipoId);
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ((int) $e->errorInfo[1] === 1062) {
                $errors[] = 'No se pudo generar un código único. Intenta nuevamente.';
            } else {
                $errors[] = 'No se pudo guardar el equipo.';
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'No se pudo generar el código del equipo.';
        }
    }
}

render('equipos/form', [
    'title' => 'Nuevo equipo',
    'equipo' => $equipo,
    'categorias' => $categorias,
    'ubicaciones' => $ubicaciones,
    'errors' => $errors,
    'action' => '/equipos/crear',
    'isEdit' => false,
    'proximosCodigos' => $proximosCodigos,
]);
