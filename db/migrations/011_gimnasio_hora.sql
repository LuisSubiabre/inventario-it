-- Hora de préstamo (Punta Arenas / Chile) — convierte fecha a datetime
ALTER TABLE gimnasio_prestamos
  MODIFY fecha_prestamo DATETIME NOT NULL;
