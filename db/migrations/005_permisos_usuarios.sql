-- Permisos granulares por usuario
USE inventario;

-- Ampliar enum con 'usuario'
ALTER TABLE usuarios
  MODIFY COLUMN rol ENUM('admin', 'visor', 'usuario') NOT NULL DEFAULT 'usuario';

ALTER TABLE usuarios
  ADD COLUMN permisos JSON NULL AFTER rol;

-- Migrar visores a usuario con solo exportación PDF
UPDATE usuarios
SET rol = 'usuario',
    permisos = JSON_ARRAY('exportar.pdf')
WHERE rol = 'visor';

UPDATE usuarios
SET permisos = NULL
WHERE rol = 'admin';

ALTER TABLE usuarios
  MODIFY COLUMN rol ENUM('admin', 'usuario') NOT NULL DEFAULT 'usuario';
