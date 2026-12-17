-- Tokens de acceso a la API de solo lectura (/api/v1/...).
-- Solo se guarda el hash SHA-256 del token; el token completo se muestra una
-- única vez al crearlo en /tokens-api (administradores).

CREATE TABLE IF NOT EXISTS api_tokens (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    token_hash CHAR(64) NOT NULL,
    prefijo VARCHAR(16) NOT NULL,
    alcances VARCHAR(255) NOT NULL DEFAULT 'audio.leer',
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_used_at TIMESTAMP NULL DEFAULT NULL,
    last_ip VARCHAR(45) NULL,
    revoked_at TIMESTAMP NULL DEFAULT NULL,
    UNIQUE KEY uq_api_tokens_hash (token_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
