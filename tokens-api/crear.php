<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/api.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/tokens-api');
}

$nombre = post_string('nombre');
if ($nombre === '' || mb_strlen($nombre) > 100) {
    flash_set('error', 'Indica para qué app es el token (máximo 100 caracteres).');
    redirect('/tokens-api');
}

$token = api_token_generar();
$stmt = db()->prepare(
    "INSERT INTO api_tokens (nombre, token_hash, prefijo, alcances, created_by) VALUES (?, ?, ?, 'audio.leer', ?)"
);
$stmt->execute([$nombre, api_token_hash($token), substr($token, 0, 12), (int) (current_user()['id'] ?? 0) ?: null]);

$_SESSION['api_token_nuevo'] = ['nombre' => $nombre, 'token' => $token];
flash_set('success', 'Token «' . $nombre . '» creado. Cópialo ahora: no se volverá a mostrar.');
redirect('/tokens-api');
