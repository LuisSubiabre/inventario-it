-- Rol de usuarios + usuario solo lectura
USE inventario;

ALTER TABLE usuarios
  ADD COLUMN rol ENUM('admin', 'visor') NOT NULL DEFAULT 'admin' AFTER password_hash;

UPDATE usuarios SET rol = 'admin' WHERE usuario = 'admin';

-- usuario: visor / contraseña: visor123
INSERT INTO usuarios (nombre, usuario, password_hash, rol)
SELECT 'Usuario consulta', 'visor', '$2y$10$HJXWnd4E4sUurfylnzkAj.dZCTsRsK/rvjBl9r46w49iKKbnN4cTa', 'visor'
WHERE NOT EXISTS (SELECT 1 FROM usuarios WHERE usuario = 'visor');
