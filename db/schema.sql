-- Inventario IT - esquema MySQL 8
CREATE DATABASE IF NOT EXISTS inventario
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE inventario;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS movimientos_insumo;
DROP TABLE IF EXISTS movimientos_equipo;
DROP TABLE IF EXISTS movimientos_audio;
DROP TABLE IF EXISTS insumos;
DROP TABLE IF EXISTS equipos;
DROP TABLE IF EXISTS audio;
DROP TABLE IF EXISTS ubicaciones;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS usuarios;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE usuarios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  usuario VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  rol ENUM('admin', 'usuario') NOT NULL DEFAULT 'usuario',
  permisos JSON NULL,
  tema VARCHAR(30) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categorias (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  tipo ENUM('equipo', 'insumo', 'audio') NOT NULL,
  codigo_prefijo VARCHAR(10) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_categorias_nombre_tipo (nombre, tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ubicaciones (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE equipos (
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
  etiqueta_impresa TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_equipos_codigo (codigo),
  KEY idx_equipos_estado (estado),
  KEY idx_equipos_categoria (categoria_id),
  KEY idx_equipos_ubicacion (ubicacion_id),
  KEY idx_equipos_etiqueta (etiqueta_impresa),
  CONSTRAINT fk_equipos_categoria FOREIGN KEY (categoria_id) REFERENCES categorias(id),
  CONSTRAINT fk_equipos_ubicacion FOREIGN KEY (ubicacion_id) REFERENCES ubicaciones(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audio (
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
  etiqueta_impresa TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_audio_codigo (codigo),
  KEY idx_audio_estado (estado),
  KEY idx_audio_categoria (categoria_id),
  KEY idx_audio_ubicacion (ubicacion_id),
  KEY idx_audio_etiqueta (etiqueta_impresa),
  CONSTRAINT fk_audio_categoria FOREIGN KEY (categoria_id) REFERENCES categorias(id),
  CONSTRAINT fk_audio_ubicacion FOREIGN KEY (ubicacion_id) REFERENCES ubicaciones(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE insumos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  categoria_id INT UNSIGNED NOT NULL,
  nombre VARCHAR(150) NOT NULL,
  marca VARCHAR(100) NULL,
  stock INT NOT NULL DEFAULT 0,
  stock_minimo INT NOT NULL DEFAULT 0,
  unidad VARCHAR(30) NOT NULL DEFAULT 'unidad',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_insumos_categoria (categoria_id),
  KEY idx_insumos_stock (stock),
  CONSTRAINT fk_insumos_categoria FOREIGN KEY (categoria_id) REFERENCES categorias(id),
  CONSTRAINT chk_insumos_stock CHECK (stock >= 0),
  CONSTRAINT chk_insumos_stock_minimo CHECK (stock_minimo >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE movimientos_equipo (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  equipo_id INT UNSIGNED NOT NULL,
  tipo ENUM('alta', 'asignacion', 'devolucion', 'reparacion', 'baja', 'cambio') NOT NULL,
  detalle VARCHAR(255) NULL,
  fecha DATE NULL,
  motivo ENUM('cambio', 'mal_estado') NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_mov_equipo_equipo (equipo_id),
  CONSTRAINT fk_mov_equipo FOREIGN KEY (equipo_id) REFERENCES equipos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE movimientos_audio (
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

CREATE TABLE movimientos_insumo (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  insumo_id INT UNSIGNED NOT NULL,
  tipo ENUM('entrada', 'salida', 'ajuste') NOT NULL,
  cantidad INT NOT NULL,
  detalle VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_mov_insumo_insumo (insumo_id),
  CONSTRAINT fk_mov_insumo FOREIGN KEY (insumo_id) REFERENCES insumos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Datos semilla
-- usuario: admin / contraseña: admin123
-- usuario: visor / contraseña: visor123 (solo consulta + exportar PDF)
INSERT INTO usuarios (nombre, usuario, password_hash, rol, permisos) VALUES
  ('Administrador', 'admin', '$2y$10$4GxcpCLbunvKlVXNJNHWgOGuN8CcFLHox2fGN0xEFMAXT5.7JlsXO', 'admin', NULL),
  ('Usuario consulta', 'visor', '$2y$10$HJXWnd4E4sUurfylnzkAj.dZCTsRsK/rvjBl9r46w49iKKbnN4cTa', 'usuario', JSON_ARRAY('exportar.pdf'));

INSERT INTO categorias (nombre, tipo, codigo_prefijo) VALUES
  ('Notebook', 'equipo', 'NB'),
  ('Proyector', 'equipo', 'PR'),
  ('Impresora', 'equipo', 'IM'),
  ('Monitor', 'equipo', 'MN'),
  ('Desktop', 'equipo', 'DT'),
  ('Toner', 'insumo', NULL),
  ('Cable', 'insumo', NULL),
  ('Mouse', 'insumo', NULL),
  ('Teclado', 'insumo', NULL),
  ('Adaptador', 'insumo', NULL),
  ('Micrófono', 'audio', 'MIC'),
  ('Cable XLR', 'audio', 'CX'),
  ('Cable jack', 'audio', 'CJ'),
  ('Caja directa', 'audio', 'DI'),
  ('Mixer', 'audio', 'MX'),
  ('Auriculares', 'audio', 'AU'),
  ('Interfaz de audio', 'audio', 'IA'),
  ('Otro', 'audio', 'OT');

INSERT INTO ubicaciones (nombre) VALUES
  ('Depósito'),
  ('Oficina'),
  ('Sala de reuniones'),
  ('Recepción'),
  ('Soporte IT');

INSERT INTO equipos (categoria_id, ubicacion_id, codigo, marca, modelo, numero_serie, estado, asignado_a, notas) VALUES
  (1, 2, 'NB-001', 'Lenovo', 'ThinkPad T14', 'SN-NB-001', 'asignado', 'Ana Pérez', 'Equipo de desarrollo'),
  (1, 1, 'NB-002', 'Dell', 'Latitude 5440', 'SN-NB-002', 'disponible', NULL, NULL),
  (2, 3, 'PR-001', 'Epson', 'EB-X51', 'SN-PR-001', 'disponible', NULL, 'Sala principal'),
  (3, 2, 'IM-001', 'HP', 'LaserJet Pro M404', 'SN-IM-001', 'asignado', 'Administración', NULL);

INSERT INTO insumos (categoria_id, nombre, marca, stock, stock_minimo, unidad) VALUES
  (6, 'Toner HP 26A', 'HP', 3, 2, 'unidad'),
  (6, 'Toner Epson 104', 'Epson', 1, 2, 'unidad'),
  (7, 'HDMI 2m', 'Genérico', 15, 5, 'unidad'),
  (7, 'USB-C a HDMI', 'Genérico', 4, 3, 'unidad'),
  (8, 'Mouse inalámbrico', 'Logitech', 8, 4, 'unidad');

INSERT INTO movimientos_equipo (equipo_id, tipo, detalle) VALUES
  (1, 'alta', 'Ingreso inicial'),
  (1, 'asignacion', 'Asignado a Ana Pérez'),
  (2, 'alta', 'Ingreso inicial'),
  (3, 'alta', 'Ingreso inicial'),
  (4, 'alta', 'Ingreso inicial'),
  (4, 'asignacion', 'Asignado a Administración');

INSERT INTO movimientos_insumo (insumo_id, tipo, cantidad, detalle) VALUES
  (1, 'entrada', 3, 'Stock inicial'),
  (2, 'entrada', 1, 'Stock inicial'),
  (3, 'entrada', 15, 'Stock inicial'),
  (4, 'entrada', 4, 'Stock inicial'),
  (5, 'entrada', 8, 'Stock inicial');

-- IDs de categorías audio: 11 Micrófono, 12 Cable XLR, 14 Caja directa (tras semillas IT+insumo)
INSERT INTO audio (categoria_id, ubicacion_id, codigo, marca, modelo, numero_serie, estado, asignado_a, notas) VALUES
  (11, 1, 'MIC-001', 'Shure', 'SM58', 'SN-MIC-001', 'disponible', NULL, 'Micrófono dinámico'),
  (12, 1, 'CX-001', 'Generic', 'XLR 5m', NULL, 'disponible', NULL, NULL),
  (14, 3, 'DI-001', 'Behringer', 'DI100', 'SN-DI-001', 'disponible', NULL, 'Caja directa activa');

INSERT INTO movimientos_audio (audio_id, tipo, detalle) VALUES
  (1, 'alta', 'Ingreso inicial'),
  (2, 'alta', 'Ingreso inicial'),
  (3, 'alta', 'Ingreso inicial');
