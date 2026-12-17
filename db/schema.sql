-- Inventario IT - esquema MySQL 8
CREATE DATABASE IF NOT EXISTS inventario
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE inventario;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS api_tokens;
DROP TABLE IF EXISTS datos_sensibles_log;
DROP TABLE IF EXISTS datos_sensibles;
DROP TABLE IF EXISTS gimnasio_auditoria;
DROP TABLE IF EXISTS gimnasio_prestamo_items;
DROP TABLE IF EXISTS gimnasio_prestamos;
DROP TABLE IF EXISTS gimnasio_materiales;
DROP TABLE IF EXISTS movimientos_insumo;
DROP TABLE IF EXISTS movimientos_equipo;
DROP TABLE IF EXISTS movimientos_audio;
DROP TABLE IF EXISTS insumos;
DROP TABLE IF EXISTS equipos;
DROP TABLE IF EXISTS audio;
DROP TABLE IF EXISTS ubicaciones;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS login_intentos;
DROP TABLE IF EXISTS usuarios;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE usuarios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  usuario VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(150) NULL,
  password_hash VARCHAR(255) NOT NULL,
  rol ENUM('admin', 'usuario') NOT NULL DEFAULT 'usuario',
  permisos JSON NULL,
  tema VARCHAR(30) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_usuarios_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Intentos de inicio de sesión fallidos (bloqueo temporal por fuerza bruta)
CREATE TABLE login_intentos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario VARCHAR(50) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_login_intentos_usuario (usuario, created_at),
  KEY idx_login_intentos_ip (ip, created_at),
  KEY idx_login_intentos_fecha (created_at)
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

CREATE TABLE gimnasio_materiales (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  unidad VARCHAR(40) NOT NULL DEFAULT 'unidad',
  activo TINYINT(1) NOT NULL DEFAULT 1,
  notas TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_gimnasio_material_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE gimnasio_prestamos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  funcionario_nombre VARCHAR(150) NOT NULL,
  funcionario_rut VARCHAR(20) NULL,
  fecha_prestamo DATETIME NOT NULL,
  estado ENUM('activo', 'parcial', 'devuelto') NOT NULL DEFAULT 'activo',
  notas TEXT NULL,
  eliminado_at DATETIME NULL DEFAULT NULL,
  eliminado_por VARCHAR(150) NULL DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_gimnasio_prestamos_estado (estado),
  KEY idx_gimnasio_prestamos_fecha (fecha_prestamo),
  KEY idx_gimnasio_prestamos_eliminado (eliminado_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE gimnasio_prestamo_items (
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

CREATE TABLE gimnasio_auditoria (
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

-- Datos sensibles (claves, accesos AnyDesk, etc.) separados de las notas.
-- Solo los administradores los ven. Usuario, clave y nota se guardan cifrados
-- (libsodium); la llave está en includes/config.php ('crypto_key') o en la
-- variable de entorno APP_CRYPTO_KEY, nunca en la base de datos.

CREATE TABLE datos_sensibles (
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
CREATE TABLE datos_sensibles_log (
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

-- Tokens de acceso a la API de solo lectura (/api/v1/...).
-- Solo se guarda el hash SHA-256 del token; el token completo se muestra una
-- única vez al crearlo en /tokens-api (administradores).

CREATE TABLE api_tokens (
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

-- Datos semilla
-- usuario: admin / contraseña: admin123
-- usuario: visor / contraseña: visor123 (solo consulta + exportar PDF)
INSERT INTO usuarios (nombre, usuario, password_hash, rol, permisos) VALUES
  ('Administrador', 'admin', '$2y$10$4GxcpCLbunvKlVXNJNHWgOGuN8CcFLHox2fGN0xEFMAXT5.7JlsXO', 'admin', NULL),
  ('Usuario consulta', 'visor', '$2y$10$HJXWnd4E4sUurfylnzkAj.dZCTsRsK/rvjBl9r46w49iKKbnN4cTa', 'usuario', JSON_ARRAY('equipos.ver', 'audio.ver', 'insumos.ver', 'exportar.pdf'));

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

INSERT INTO gimnasio_materiales (nombre, stock, unidad, notas) VALUES
  ('Petos', 40, 'unidad', 'Petos / pecheras'),
  ('Balones', 20, 'unidad', 'Balones de fútbol / básquet / otros'),
  ('Conos', 30, 'unidad', NULL),
  ('Pesas', 15, 'unidad', 'Pesas o mancuernas');
