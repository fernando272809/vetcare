-- Ejecutar una sola vez en phpMyAdmin, base veterinariadb.
-- Conserva las cuentas y sus registros historicos.
USE veterinariadb;
ALTER TABLE usuario ADD COLUMN activo TINYINT(1) NOT NULL DEFAULT 1;
