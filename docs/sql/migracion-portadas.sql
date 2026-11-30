-- ==============================================================================
-- BookVerse — Migración: columna `portada` en la tabla `libros`
-- Para bases de datos ya creadas con una versión anterior de schema.sql.
-- En una instalación nueva no hace falta: schema.sql ya la incluye.
-- ==============================================================================
USE `bookverse_db`;

ALTER TABLE `libros`
  ADD COLUMN `portada` VARCHAR(120) DEFAULT NULL
  COMMENT 'Nombre del archivo dentro de assets/img/; NULL = portada generada con CSS'
  AFTER `descripcion`;

UPDATE `libros` SET `portada` = 'cien-anos-de-soledad.webp'          WHERE `id` = 1;
UPDATE `libros` SET `portada` = 'el-sabueso-de-los-baskerville.webp' WHERE `id` = 5;
UPDATE `libros` SET `portada` = 'orgullo-y-prejuicio.webp'           WHERE `id` = 6;
UPDATE `libros` SET `portada` = 'dracula.webp'                       WHERE `id` = 8;
