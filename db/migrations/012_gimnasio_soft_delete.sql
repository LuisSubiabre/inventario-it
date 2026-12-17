-- Borrado lógico de préstamos + historial de auditoría
-- Segura de re-ejecutar: no falla si las columnas ya existen.

-- Columnas (solo si faltan)
SET @db := DATABASE();

SET @exists_eliminado_at := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gimnasio_prestamos' AND COLUMN_NAME = 'eliminado_at'
);
SET @sql_eliminado_at := IF(
  @exists_eliminado_at = 0,
  'ALTER TABLE gimnasio_prestamos ADD COLUMN eliminado_at DATETIME NULL DEFAULT NULL AFTER notas',
  'SELECT 1'
);
PREPARE stmt FROM @sql_eliminado_at;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @exists_eliminado_por := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gimnasio_prestamos' AND COLUMN_NAME = 'eliminado_por'
);
SET @sql_eliminado_por := IF(
  @exists_eliminado_por = 0,
  'ALTER TABLE gimnasio_prestamos ADD COLUMN eliminado_por VARCHAR(150) NULL DEFAULT NULL AFTER eliminado_at',
  'SELECT 1'
);
PREPARE stmt FROM @sql_eliminado_por;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Índice (solo si falta)
SET @exists_idx := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gimnasio_prestamos' AND INDEX_NAME = 'idx_gimnasio_prestamos_eliminado'
);
SET @sql_idx := IF(
  @exists_idx = 0,
  'ALTER TABLE gimnasio_prestamos ADD KEY idx_gimnasio_prestamos_eliminado (eliminado_at)',
  'SELECT 1'
);
PREPARE stmt FROM @sql_idx;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Tabla de auditoría
CREATE TABLE IF NOT EXISTS gimnasio_auditoria (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  prestamo_id INT UNSIGNED NULL,
  accion VARCHAR(40) NOT NULL,
  detalle TEXT NULL,
  usuario_id INT UNSIGNED NULL,
  usuario_nombre VARCHAR(150) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_gimnasio_auditoria_prestamo (prestamo_id),
  KEY idx_gimnasio_auditoria_accion (accion),
  KEY idx_gimnasio_auditoria_fecha (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
