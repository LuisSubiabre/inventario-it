-- Tema visual elegido por cada usuario (ver includes/temas.php). NULL = tema predeterminado.
USE inventario;

ALTER TABLE usuarios
  ADD COLUMN tema VARCHAR(30) NULL AFTER permisos;
