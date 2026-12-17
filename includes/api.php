<?php

declare(strict_types=1);

/**
 * API JSON de solo lectura. No usa sesión ni cookies: cada petición se
 * autentica con un token (Authorization: Bearer ... o X-Api-Key).
 */

const API_TOKEN_PREFIJO = 'inv_';

function api_token_generar(): string
{
    return API_TOKEN_PREFIJO . bin2hex(random_bytes(24));
}

function api_token_hash(string $token): string
{
    return hash('sha256', $token);
}

function api_cors(): void
{
    $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
    $permitidos = app_config()['api_cors_origins'] ?? [];
    if ($origin === '' || !is_array($permitidos) || !$permitidos) {
        return;
    }
    if (in_array('*', $permitidos, true)) {
        header('Access-Control-Allow-Origin: *');
    } elseif (in_array($origin, $permitidos, true)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Vary: Origin');
    } else {
        return;
    }
    header('Access-Control-Allow-Methods: GET, OPTIONS');
    header('Access-Control-Allow-Headers: Authorization, X-Api-Key, Content-Type');
    header('Access-Control-Max-Age: 600');
}

function api_send(int $codigo, array $cuerpo): never
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($cuerpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
    exit;
}

function api_error(int $codigo, string $mensaje): never
{
    api_send($codigo, ['error' => ['codigo' => $codigo, 'mensaje' => $mensaje]]);
}

function api_token_de_peticion(): ?string
{
    $auth = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if ($auth === '' && function_exists('getallheaders')) {
        foreach (getallheaders() as $nombre => $valor) {
            if (strcasecmp((string) $nombre, 'Authorization') === 0) {
                $auth = (string) $valor;
                break;
            }
        }
    }
    if (preg_match('/^\s*Bearer\s+(\S+)\s*$/i', $auth, $m)) {
        return $m[1];
    }
    $key = trim((string) ($_SERVER['HTTP_X_API_KEY'] ?? ''));

    return $key !== '' ? $key : null;
}

/** Devuelve la fila del token válido o termina con 401. */
function api_autenticar(PDO $pdo, string $alcance): array
{
    $token = api_token_de_peticion();
    if ($token === null) {
        header('WWW-Authenticate: Bearer');
        api_error(401, 'Falta el token. Envíalo en la cabecera «Authorization: Bearer <token>».');
    }

    try {
        $stmt = $pdo->prepare('SELECT * FROM api_tokens WHERE token_hash = ? AND revoked_at IS NULL LIMIT 1');
        $stmt->execute([api_token_hash($token)]);
        $fila = $stmt->fetch();
    } catch (PDOException $e) {
        error_log('api_tokens: ' . $e->getMessage());
        api_error(503, 'La API no está habilitada (falta aplicar la migración 018_api_tokens.sql).');
    }

    if (!$fila) {
        header('WWW-Authenticate: Bearer error="invalid_token"');
        api_error(401, 'Token inválido o revocado.');
    }

    $alcances = array_map('trim', explode(',', (string) $fila['alcances']));
    if (!in_array($alcance, $alcances, true)) {
        api_error(403, 'El token no tiene acceso a este recurso.');
    }

    // Último uso (como mucho una escritura por minuto por token)
    $ultimo = $fila['last_used_at'] ? strtotime((string) $fila['last_used_at']) : 0;
    if (time() - (int) $ultimo > 60) {
        $pdo->prepare('UPDATE api_tokens SET last_used_at = NOW(), last_ip = ? WHERE id = ?')
            ->execute([client_ip(), $fila['id']]);
    }

    return $fila;
}

function api_fecha(?string $valor): ?string
{
    if ($valor === null || $valor === '') {
        return null;
    }

    return (new DateTimeImmutable($valor, app_timezone()))->format(DATE_ATOM);
}

/** Lee un entero positivo de la query string; null si no viene o no es válido. */
function api_get_int(string $clave): ?int
{
    $v = $_GET[$clave] ?? null;
    if ($v === null || $v === '' || !ctype_digit((string) $v)) {
        return null;
    }

    return (int) $v;
}

/** Formato público de un ítem de audio: sin notas ni datos sensibles. */
function api_audio_formato(array $r): array
{
    return [
        'id' => (int) $r['id'],
        'codigo' => $r['codigo'],
        'marca' => $r['marca'],
        'modelo' => $r['modelo'],
        'numero_serie' => $r['numero_serie'],
        'estado' => $r['estado'],
        'estado_label' => estado_label((string) $r['estado']),
        'asignado_a' => $r['asignado_a'],
        'categoria' => ['id' => (int) $r['categoria_id'], 'nombre' => $r['categoria']],
        'ubicacion' => $r['ubicacion_id'] !== null
            ? ['id' => (int) $r['ubicacion_id'], 'nombre' => $r['ubicacion']]
            : null,
        'etiqueta_impresa' => (bool) $r['etiqueta_impresa'],
        'url_consulta' => rtrim((string) (app_config()['base_url'] ?? ''), '/') . '/i/' . rawurlencode((string) $r['codigo']),
        'creado' => api_fecha($r['created_at']),
        'actualizado' => api_fecha($r['updated_at']),
    ];
}
