<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

function revelar_responder(int $codigo, array $datos): never
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    revelar_responder(405, ['ok' => false, 'error' => 'Método no permitido.']);
}

if (!is_admin()) {
    revelar_responder(403, ['ok' => false, 'error' => 'Solo un administrador puede ver datos sensibles.']);
}

$pdo = db();
$id = (int) post_int('id', 0);

$stmt = $pdo->prepare('SELECT * FROM datos_sensibles WHERE id = ?');
$stmt->execute([$id]);
$dato = $stmt->fetch();

if (!$dato) {
    revelar_responder(404, ['ok' => false, 'error' => 'Dato sensible no encontrado.']);
}

$usuario = sensibles_descifrar($dato['usuario_cifrado']);
$valor = sensibles_descifrar($dato['valor_cifrado']);
$nota = sensibles_descifrar($dato['nota_cifrada']);

if ($usuario === null || $valor === null || $nota === null) {
    revelar_responder(500, ['ok' => false, 'error' => 'No se pudo descifrar. Revisa que crypto_key sea la misma con que se guardó.']);
}

sensibles_registrar($pdo, $id, (string) $dato['tipo'], (int) $dato['item_id'], (string) $dato['etiqueta'], 'ver');

revelar_responder(200, [
    'ok' => true,
    'etiqueta' => $dato['etiqueta'],
    'usuario' => $usuario,
    'valor' => $valor,
    'nota' => $nota,
]);
