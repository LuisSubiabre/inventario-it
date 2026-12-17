<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/api.php';

require_admin();

$pdo = db();
$error = null;
$tokens = [];

try {
    $tokens = $pdo->query(
        'SELECT t.id, t.nombre, t.prefijo, t.alcances, t.created_at, t.last_used_at, t.last_ip, t.revoked_at,
                u.nombre AS creado_por
         FROM api_tokens t
         LEFT JOIN usuarios u ON u.id = t.created_by
         ORDER BY t.revoked_at IS NULL DESC, t.created_at DESC'
    )->fetchAll();
} catch (PDOException $e) {
    error_log('api_tokens: ' . $e->getMessage());
    $error = 'Falta aplicar la migración db/migrations/018_api_tokens.sql.';
}

// El token completo se muestra una sola vez, justo después de crearlo.
$tokenNuevo = $_SESSION['api_token_nuevo'] ?? null;
unset($_SESSION['api_token_nuevo']);

render('tokens-api/index', [
    'title' => 'API',
    'tokens' => $tokens,
    'tokenNuevo' => is_array($tokenNuevo) ? $tokenNuevo : null,
    'error' => $error,
    'baseUrl' => rtrim((string) (app_config()['base_url'] ?? ''), '/'),
]);
