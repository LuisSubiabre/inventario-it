-- Agregar fecha y motivo a movimientos de equipo (devoluciones)
USE inventario;

ALTER TABLE movimientos_equipo
  ADD COLUMN fecha DATE NULL AFTER detalle,
  ADD COLUMN motivo ENUM('cambio', 'mal_estado') NULL AFTER fecha;
