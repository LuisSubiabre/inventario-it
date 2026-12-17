<?php

declare(strict_types=1);

/**
 * Datos sensibles por equipo / ítem de audio (claves, accesos remotos...).
 * Solo administradores. Usuario, clave y nota se guardan cifrados con
 * libsodium (secretbox); la llave vive fuera de la base de datos.
 */

const SENSIBLES_TIPOS = [
    'equipo' => ['tabla' => 'equipos', 'ruta' => '/equipos/ver?id='],
    'audio' => ['tabla' => 'audio', 'ruta' => '/audio/ver?id='],
];

/** Llave binaria de 32 bytes, o null si no está configurada o es inválida. */
function sensibles_key(): ?string
{
    static $key = false;
    if ($key !== false) {
        return $key;
    }

    $raw = trim((string) (getenv('APP_CRYPTO_KEY') ?: (app_config()['crypto_key'] ?? '')));
    $bin = $raw !== '' ? base64_decode($raw, true) : false;
    $key = (is_string($bin) && strlen($bin) === SODIUM_CRYPTO_SECRETBOX_KEYBYTES) ? $bin : null;

    return $key;
}

function sensibles_key_ok(): bool
{
    return sensibles_key() !== null;
}

/** Llave nueva en base64, para mostrar al admin cuando falta configurarla. */
function sensibles_generar_key(): string
{
    return base64_encode(random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES));
}

function sensibles_cifrar(?string $plano): ?string
{
    if ($plano === null || $plano === '') {
        return null;
    }
    $key = sensibles_key();
    if ($key === null) {
        throw new RuntimeException('Falta configurar la llave de cifrado (crypto_key).');
    }
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

    return 'v1:' . base64_encode($nonce . sodium_crypto_secretbox($plano, $nonce, $key));
}

/** Devuelve el texto plano, '' si no hay valor, o null si no se pudo descifrar. */
function sensibles_descifrar(?string $guardado): ?string
{
    if ($guardado === null || $guardado === '') {
        return '';
    }
    $key = sensibles_key();
    if ($key === null || !str_starts_with($guardado, 'v1:')) {
        return null;
    }
    $bin = base64_decode(substr($guardado, 3), true);
    if (!is_string($bin) || strlen($bin) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
        return null;
    }
    $nonce = substr($bin, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $plano = sodium_crypto_secretbox_open(substr($bin, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, $key);

    return $plano === false ? null : $plano;
}

function sensibles_tipo_valido(string $tipo): bool
{
    return isset(SENSIBLES_TIPOS[$tipo]);
}

function sensibles_ruta_item(string $tipo, int $itemId): string
{
    return SENSIBLES_TIPOS[$tipo]['ruta'] . $itemId;
}

function sensibles_item_existe(PDO $pdo, string $tipo, int $itemId): bool
{
    $tabla = SENSIBLES_TIPOS[$tipo]['tabla'];
    $stmt = $pdo->prepare("SELECT 1 FROM {$tabla} WHERE id = ?");
    $stmt->execute([$itemId]);

    return (bool) $stmt->fetchColumn();
}

/** Lista sin descifrar nada: solo etiqueta y qué campos tienen valor. */
function sensibles_listar(PDO $pdo, string $tipo, int $itemId): array
{
    $stmt = $pdo->prepare(
        "SELECT d.id, d.etiqueta, d.usuario_cifrado IS NOT NULL AS tiene_usuario,
                d.nota_cifrada IS NOT NULL AS tiene_nota, d.updated_at, u.nombre AS actualizado_por
         FROM datos_sensibles d
         LEFT JOIN usuarios u ON u.id = COALESCE(d.updated_by, d.created_by)
         WHERE d.tipo = ? AND d.item_id = ?
         ORDER BY d.etiqueta, d.id"
    );
    $stmt->execute([$tipo, $itemId]);

    return $stmt->fetchAll();
}

function sensibles_log_item(PDO $pdo, string $tipo, int $itemId, int $limite = 15): array
{
    $stmt = $pdo->prepare(
        'SELECT etiqueta, accion, usuario_nombre, ip, created_at
         FROM datos_sensibles_log
         WHERE tipo = ? AND item_id = ?
         ORDER BY created_at DESC, id DESC
         LIMIT ' . max(1, $limite)
    );
    $stmt->execute([$tipo, $itemId]);

    return $stmt->fetchAll();
}

function sensibles_registrar(PDO $pdo, ?int $datoId, string $tipo, int $itemId, string $etiqueta, string $accion): void
{
    $user = current_user();
    $stmt = $pdo->prepare(
        'INSERT INTO datos_sensibles_log (dato_id, tipo, item_id, etiqueta, accion, usuario_id, usuario_nombre, ip)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $datoId,
        $tipo,
        $itemId,
        mb_substr($etiqueta, 0, 100),
        $accion,
        $user['id'] ?? null,
        isset($user['nombre']) ? mb_substr((string) $user['nombre'], 0, 100) : null,
        client_ip(),
    ]);
}

/** Al eliminar un equipo o ítem de audio, borra también sus datos sensibles. */
function sensibles_borrar_item(PDO $pdo, string $tipo, int $itemId): void
{
    try {
        foreach (sensibles_listar($pdo, $tipo, $itemId) as $dato) {
            sensibles_registrar($pdo, (int) $dato['id'], $tipo, $itemId, (string) $dato['etiqueta'], 'eliminar');
        }
        $del = $pdo->prepare('DELETE FROM datos_sensibles WHERE tipo = ? AND item_id = ?');
        $del->execute([$tipo, $itemId]);
    } catch (PDOException $e) {
        // Si la migración 017 no está aplicada, no impedir el borrado del ítem.
        error_log('datos_sensibles: ' . $e->getMessage());
    }
}

/** Datos para la tarjeta de la vista de detalle (solo admin). */
function sensibles_vista(PDO $pdo, string $tipo, int $itemId): ?array
{
    if (!is_admin()) {
        return null;
    }
    try {
        return [
            'tipo' => $tipo,
            'itemId' => $itemId,
            'keyOk' => sensibles_key_ok(),
            'datos' => sensibles_listar($pdo, $tipo, $itemId),
            'log' => sensibles_log_item($pdo, $tipo, $itemId),
            'error' => null,
        ];
    } catch (PDOException $e) {
        error_log('datos_sensibles: ' . $e->getMessage());

        return ['tipo' => $tipo, 'itemId' => $itemId, 'keyOk' => sensibles_key_ok(), 'datos' => [], 'log' => [],
            'error' => 'Falta aplicar la migración db/migrations/017_datos_sensibles.sql.'];
    }
}

/** Heurística: ¿las notas parecen contener claves o accesos? */
function notas_parecen_sensibles(?string $notas): bool
{
    if ($notas === null || trim($notas) === '') {
        return false;
    }

    return (bool) preg_match('/clave|contrase|password|passwd|\bpass\b|anydesk|teamviewer|\bpin\b|usuario\s*:|user\s*:/iu', $notas);
}
