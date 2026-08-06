-- Migración: agregar usuarios a una DB ya existente
USE inventario;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  usuario VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- usuario: admin / contraseña: admin123
INSERT INTO usuarios (nombre, usuario, password_hash)
SELECT 'Administrador', 'admin', '$2y$10$4GxcpCLbunvKlVXNJNHWgOGuN8CcFLHox2fGN0xEFMAXT5.7JlsXO'
WHERE NOT EXISTS (SELECT 1 FROM usuarios WHERE usuario = 'admin');
