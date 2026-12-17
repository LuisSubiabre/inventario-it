<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido.']);
    exit;
}

$tipo = post_string('tipo');
$id = post_int('id', 0);
$valor = isset($_POST['valor']) ? (int) $_POST['valor'] : null;

if (!in_array($tipo, ['equipo', 'audio'], true) || $id <= 0 || ($valor !== 0 && $valor !== 1)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Datos inválidos.']);
    exit;
}

if ($tipo === 'equipo') {
    if (!can_view('equipos') || !can_any(['etiquetas.imprimir', 'equipos.editar'])) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Sin permiso.']);
        exit;
    }
    $tabla = 'equipos';
} else {
    if (!can_view('audio') || !can_any(['etiquetas.imprimir', 'audio.editar'])) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Sin permiso.']);
        exit;
    }
    $tabla = 'audio';
}

$pdo = db();
$check = $pdo->prepare("SELECT id FROM {$tabla} WHERE id = ?");
$check->execute([$id]);
if (!$check->fetch()) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Ítem no encontrado.']);
    exit;
}

$stmt = $pdo->prepare("UPDATE {$tabla} SET etiqueta_impresa = ? WHERE id = ?");
$stmt->execute([$valor, $id]);

echo json_encode([
    'ok' => true,
    'id' => $id,
    'tipo' => $tipo,
    'etiqueta_impresa' => $valor,
]);
