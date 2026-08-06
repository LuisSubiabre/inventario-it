-- Corrige tilde de Micrófono (doble UTF-8) y agrega categoría Otro
USE inventario;

SET NAMES utf8mb4;

UPDATE categorias
SET nombre = 'Micrófono'
WHERE tipo = 'audio'
  AND (
    nombre = 'MicrÃ³fono'
    OR HEX(nombre) = '4D696372C383C2B3666F6E6F'
    OR nombre LIKE 'Micr%fono'
  );

UPDATE audio
SET notas = 'Micrófono dinámico'
WHERE codigo = 'MIC-001'
  AND (
    notas LIKE 'Micr%fono din%'
    OR notas LIKE 'MicrÃ³fono%'
  );

INSERT IGNORE INTO categorias (nombre, tipo, codigo_prefijo)
VALUES ('Otro', 'audio', 'OT');
