-- Marca si el ítem ya tiene etiqueta impresa
USE inventario;

ALTER TABLE equipos
  ADD COLUMN etiqueta_impresa TINYINT(1) NOT NULL DEFAULT 0 AFTER notas,
  ADD KEY idx_equipos_etiqueta (etiqueta_impresa);

ALTER TABLE audio
  ADD COLUMN etiqueta_impresa TINYINT(1) NOT NULL DEFAULT 0 AFTER notas,
  ADD KEY idx_audio_etiqueta (etiqueta_impresa);
