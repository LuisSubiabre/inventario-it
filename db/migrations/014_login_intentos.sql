-- Intentos de inicio de sesión fallidos, para bloquear temporalmente ataques de fuerza bruta
-- (ver login_bloqueado() en includes/auth.php). Se limpian solos después de un día.
USE inventario;

CREATE TABLE IF NOT EXISTS login_intentos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario VARCHAR(50) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_login_intentos_usuario (usuario, created_at),
  KEY idx_login_intentos_ip (ip, created_at),
  KEY idx_login_intentos_fecha (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
