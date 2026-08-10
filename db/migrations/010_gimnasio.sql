-- Módulo gimnasio: materiales y préstamos por cantidad

CREATE TABLE IF NOT EXISTS gimnasio_materiales (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  unidad VARCHAR(40) NOT NULL DEFAULT 'unidad',
  activo TINYINT(1) NOT NULL DEFAULT 1,
  notas TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_gimnasio_material_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gimnasio_prestamos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  funcionario_nombre VARCHAR(150) NOT NULL,
  funcionario_rut VARCHAR(20) NULL,
  fecha_prestamo DATETIME NOT NULL,
  estado ENUM('activo', 'parcial', 'devuelto') NOT NULL DEFAULT 'activo',
  notas TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_gimnasio_prestamos_estado (estado),
  KEY idx_gimnasio_prestamos_fecha (fecha_prestamo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gimnasio_prestamo_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  prestamo_id INT UNSIGNED NOT NULL,
  material_id INT UNSIGNED NOT NULL,
  cantidad INT UNSIGNED NOT NULL,
  cantidad_devuelta INT UNSIGNED NOT NULL DEFAULT 0,
  KEY idx_gimnasio_items_prestamo (prestamo_id),
  KEY idx_gimnasio_items_material (material_id),
  CONSTRAINT fk_gimnasio_items_prestamo FOREIGN KEY (prestamo_id) REFERENCES gimnasio_prestamos(id) ON DELETE CASCADE,
  CONSTRAINT fk_gimnasio_items_material FOREIGN KEY (material_id) REFERENCES gimnasio_materiales(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO gimnasio_materiales (nombre, stock, unidad, notas)
SELECT * FROM (
  SELECT 'Petos' AS nombre, 40 AS stock, 'unidad' AS unidad, 'Petos / pecheras' AS notas
  UNION ALL SELECT 'Balones', 20, 'unidad', 'Balones de fútbol / basquet / otros'
  UNION ALL SELECT 'Conos', 30, 'unidad', NULL
  UNION ALL SELECT 'Pesas', 15, 'unidad', 'Pesas o mancuernas'
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM gimnasio_materiales LIMIT 1);
