<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_permission('audio.crear');

$pdo = db();
$categorias = $pdo->query(
    "SELECT id, nombre, codigo_prefijo FROM categorias WHERE tipo = 'audio' ORDER BY nombre"
)->fetchAll();
$ubicaciones = $pdo->query('SELECT id, nombre FROM ubicaciones ORDER BY nombre')->fetchAll();
$errors = [];

$proximosCodigos = [];
foreach ($categorias as $cat) {
    $prefijo = categoria_prefijo($cat['codigo_prefijo'] ?? null, (string) $cat['nombre']);
    $like = $prefijo . '-%';
    $maxStmt = $pdo->prepare(
        "SELECT codigo FROM audio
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

$item = [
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
    $item = [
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

    if (!$item['categoria_id']) {
        $errors[] = 'La categoría es obligatoria.';
    }
    if (!in_array($item['estado'], $estados, true)) {
        $errors[] = 'Estado inválido.';
    }
    if ($item['estado'] === 'asignado' && $item['asignado_a'] === '') {
        $errors[] = 'Indica a quién está asignado.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $item['codigo'] = siguiente_codigo_audio($pdo, (int) $item['categoria_id']);

            $stmt = $pdo->prepare(
                'INSERT INTO audio (categoria_id, ubicacion_id, codigo, marca, modelo, numero_serie, estado, asignado_a, notas)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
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
            ]);

            $itemId = (int) $pdo->lastInsertId();
            $detalle = 'Alta de audio con código ' . $item['codigo'];
            if ($item['estado'] === 'asignado') {
                $detalle .= ' asignado a ' . $item['asignado_a'];
            }

            $mov = $pdo->prepare('INSERT INTO movimientos_audio (audio_id, tipo, detalle) VALUES (?, ?, ?)');
            $mov->execute([$itemId, 'alta', $detalle]);

            $pdo->commit();
            flash_set('success', 'Ítem de audio creado con código ' . $item['codigo'] . '.');
            redirect('/audio/ver?id=' . $itemId);
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ((int) $e->errorInfo[1] === 1062) {
                $errors[] = 'No se pudo generar un código único. Intenta nuevamente.';
            } else {
                $errors[] = 'No se pudo guardar el ítem.';
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'No se pudo generar el código del ítem.';
        }
    }
}

render('audio/form', [
    'title' => 'Nuevo ítem de audio',
    'item' => $item,
    'categorias' => $categorias,
    'ubicaciones' => $ubicaciones,
    'errors' => $errors,
    'action' => '/audio/crear',
    'isEdit' => false,
    'proximosCodigos' => $proximosCodigos,
]);
