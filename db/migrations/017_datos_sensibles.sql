-- Datos sensibles (claves, accesos AnyDesk, etc.) separados de las notas.
-- Solo los administradores los ven. Usuario, clave y nota se guardan cifrados
-- (libsodium); la llave está en includes/config.php ('crypto_key') o en la
-- variable de entorno APP_CRYPTO_KEY, nunca en la base de datos.

CREATE TABLE IF NOT EXISTS datos_sensibles (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    tipo ENUM('equipo','audio') NOT NULL,
    item_id INT UNSIGNED NOT NULL,
    etiqueta VARCHAR(100) NOT NULL,
    usuario_cifrado TEXT NULL,
    valor_cifrado TEXT NOT NULL,
    nota_cifrada TEXT NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_datos_sensibles_item (tipo, item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Registro de quién vio, creó, editó o eliminó cada dato sensible.
CREATE TABLE IF NOT EXISTS datos_sensibles_log (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    dato_id INT UNSIGNED NULL,
    tipo ENUM('equipo','audio') NOT NULL,
    item_id INT UNSIGNED NOT NULL,
    etiqueta VARCHAR(100) NOT NULL,
    accion ENUM('ver','crear','editar','eliminar') NOT NULL,
    usuario_id INT UNSIGNED NULL,
    usuario_nombre VARCHAR(100) NULL,
    ip VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_sensibles_log_item (tipo, item_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
