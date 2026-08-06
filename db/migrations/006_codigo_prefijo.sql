-- Prefijo de código por categoría (equipos)
USE inventario;

ALTER TABLE categorias
  ADD COLUMN codigo_prefijo VARCHAR(10) NULL AFTER tipo;

UPDATE categorias SET codigo_prefijo = 'NB' WHERE nombre = 'Notebook' AND tipo = 'equipo';
UPDATE categorias SET codigo_prefijo = 'PR' WHERE nombre = 'Proyector' AND tipo = 'equipo';
UPDATE categorias SET codigo_prefijo = 'IM' WHERE nombre = 'Impresora' AND tipo = 'equipo';
UPDATE categorias SET codigo_prefijo = 'MN' WHERE nombre = 'Monitor' AND tipo = 'equipo';
UPDATE categorias SET codigo_prefijo = 'DT' WHERE nombre = 'Desktop' AND tipo = 'equipo';

-- Prefijos por defecto para el resto de categorías de equipo sin prefijo
UPDATE categorias
SET codigo_prefijo = UPPER(LEFT(REPLACE(REPLACE(REPLACE(REPLACE(nombre, 'á','a'), 'é','e'), 'í','i'), 'ó','o'), 2))
WHERE tipo = 'equipo' AND (codigo_prefijo IS NULL OR codigo_prefijo = '');
