-- Sección Audio: categorías tipo audio + activos unitarios con codigo_prefijo
USE inventario;

ALTER TABLE categorias
  MODIFY COLUMN tipo ENUM('equipo', 'insumo', 'audio') NOT NULL;

CREATE TABLE IF NOT EXISTS audio (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  categoria_id INT UNSIGNED NOT NULL,
  ubicacion_id INT UNSIGNED NULL,
  codigo VARCHAR(50) NOT NULL,
  marca VARCHAR(100) NULL,
  modelo VARCHAR(100) NULL,
  numero_serie VARCHAR(100) NULL,
  estado ENUM('disponible', 'asignado', 'reparacion', 'baja') NOT NULL DEFAULT 'disponible',
  asignado_a VARCHAR(150) NULL,
  notas TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_audio_codigo (codigo),
  KEY idx_audio_estado (estado),
  KEY idx_audio_categoria (categoria_id),
  KEY idx_audio_ubicacion (ubicacion_id),
  CONSTRAINT fk_audio_categoria FOREIGN KEY (categoria_id) REFERENCES categorias(id),
  CONSTRAINT fk_audio_ubicacion FOREIGN KEY (ubicacion_id) REFERENCES ubicaciones(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS movimientos_audio (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  audio_id INT UNSIGNED NOT NULL,
  tipo ENUM('alta', 'asignacion', 'devolucion', 'reparacion', 'baja', 'cambio') NOT NULL,
  detalle VARCHAR(255) NULL,
  fecha DATE NULL,
  motivo ENUM('cambio', 'mal_estado') NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_mov_audio_audio (audio_id),
  CONSTRAINT fk_mov_audio FOREIGN KEY (audio_id) REFERENCES audio(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO categorias (nombre, tipo, codigo_prefijo) VALUES
  ('Micrófono', 'audio', 'MIC'),
  ('Cable XLR', 'audio', 'CX'),
  ('Cable jack', 'audio', 'CJ'),
  ('Caja directa', 'audio', 'DI'),
  ('Mixer', 'audio', 'MX'),
  ('Auriculares', 'audio', 'AU'),
  ('Interfaz de audio', 'audio', 'IA'),
  ('Otro', 'audio', 'OT');
