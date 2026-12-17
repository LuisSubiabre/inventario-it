-- Correo electrónico de cada usuario (opcional, único cuando se indica).
USE inventario;

ALTER TABLE usuarios
  ADD COLUMN email VARCHAR(150) NULL AFTER usuario,
  ADD UNIQUE KEY uq_usuarios_email (email);
