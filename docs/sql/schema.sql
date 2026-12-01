-- ==============================================================================
-- BookVerse — Club de Lectura
-- Script de creación de base de datos y carga de datos iniciales
-- Módulos: DWC · DWS · DIW
-- ==============================================================================

-- Creación y selección de la base de datos
CREATE DATABASE IF NOT EXISTS `bookverse_db`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `bookverse_db`;

-- Desactivar temporalmente la comprobación de claves foráneas para borrado seguro
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `lista_lecturas`;
DROP TABLE IF EXISTS `resenas`;
DROP TABLE IF EXISTS `libros`;
DROP TABLE IF EXISTS `generos`;
DROP TABLE IF EXISTS `usuarios`;

SET FOREIGN_KEY_CHECKS = 1;

-- ==============================================================================
-- 1. TABLA: usuarios
-- ==============================================================================
CREATE TABLE `usuarios` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `es_admin` TINYINT(1) NOT NULL DEFAULT 0,
  `fecha_registro` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_usuario_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 2. TABLA: generos
-- ==============================================================================
CREATE TABLE `generos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(80) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_genero_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 3. TABLA: libros (Entidad Principal)
-- ==============================================================================
CREATE TABLE `libros` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `titulo` VARCHAR(255) NOT NULL,
  `autor` VARCHAR(150) NOT NULL,
  `isbn` VARCHAR(20) NOT NULL,
  `descripcion` TEXT NOT NULL,
  `genero_id` INT UNSIGNED NOT NULL,
  `creado_por` INT UNSIGNED NOT NULL,
  `estado` ENUM('pendiente', 'publicado', 'rechazado') NOT NULL DEFAULT 'pendiente',
  `fecha_envio` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_libro_isbn` (`isbn`),
  KEY `idx_libro_genero` (`genero_id`),
  KEY `idx_libro_creador` (`creado_por`),
  KEY `idx_libro_estado` (`estado`),
  CONSTRAINT `fk_libros_genero` FOREIGN KEY (`genero_id`) 
    REFERENCES `generos` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_libros_usuario` FOREIGN KEY (`creado_por`) 
    REFERENCES `usuarios` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 4. TABLA: resenas (Entidad Relacionada)
-- ==============================================================================
CREATE TABLE `resenas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `libro_id` INT UNSIGNED NOT NULL,
  `usuario_id` INT UNSIGNED NOT NULL,
  `valoracion` TINYINT UNSIGNED NOT NULL,
  `texto` TEXT NOT NULL,
  `fecha` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_usuario_libro` (`usuario_id`, `libro_id`),
  KEY `idx_resena_libro` (`libro_id`),
  KEY `idx_resena_usuario` (`usuario_id`),
  CONSTRAINT `fk_resenas_libro` FOREIGN KEY (`libro_id`) 
    REFERENCES `libros` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_resenas_usuario` FOREIGN KEY (`usuario_id`) 
    REFERENCES `usuarios` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `chk_resena_valoracion` CHECK (`valoracion` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 5. TABLA: lista_lecturas (Relación N:M)
-- ==============================================================================
CREATE TABLE `lista_lecturas` (
  `usuario_id` INT UNSIGNED NOT NULL,
  `libro_id` INT UNSIGNED NOT NULL,
  `estado` ENUM('quiero_leer', 'leyendo', 'leido') NOT NULL DEFAULT 'quiero_leer',
  `fecha` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`usuario_id`, `libro_id`),
  KEY `idx_lista_usuario` (`usuario_id`),
  KEY `idx_lista_libro` (`libro_id`),
  CONSTRAINT `fk_lista_usuario` FOREIGN KEY (`usuario_id`) 
    REFERENCES `usuarios` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_lista_libro` FOREIGN KEY (`libro_id`) 
    REFERENCES `libros` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- INSERCIÓN DE DATOS DE PRUEBA
-- ==============================================================================

-- ------------------------------------------------------------------------------
-- Usuarios de prueba (contraseñas cifradas con password_hash(..., PASSWORD_BCRYPT)):
-- 1. admin@bookverse.local   (Contraseña: Admin1234!)   [Administrador]
-- 2. lector@bookverse.local  (Contraseña: Lector1234!)  [Lector]
-- ------------------------------------------------------------------------------
INSERT INTO `usuarios` (`id`, `nombre`, `email`, `password_hash`, `es_admin`, `fecha_registro`) VALUES
(1, 'Administrador BookVerse', 'admin@bookverse.local', '$2y$10$DpG.xUI7zdwNZ1qb2w2QZ.tkO/AntSZzBttYnaUMYPKNWBEvoJmGu', 1, '2026-11-01 10:00:00'),
(2, 'Lector de Prueba', 'lector@bookverse.local', '$2y$10$/dXCKGrE4hGOXrnIskk8dOviyT6Frjp23x0S9QRBCdE2O/VCpNTfS', 0, '2026-11-02 11:30:00');

-- ------------------------------------------------------------------------------
-- Géneros literarios
-- ------------------------------------------------------------------------------
INSERT INTO `generos` (`id`, `nombre`) VALUES
(1, 'Ficción contemporánea'),
(2, 'Ciencia ficción'),
(3, 'Fantasía'),
(4, 'Novela negra y policiaca'),
(5, 'Clásicos universales'),
(6, 'Terror y suspense'),
(7, 'Ensayo y divulgación'),
(8, 'Aventuras y juvenil');

-- ------------------------------------------------------------------------------
-- Libros: los cuatro que tienen portada en assets/img, todos publicados.
-- Para probar la moderación, el lector puede proponer uno desde el formulario.
-- ------------------------------------------------------------------------------
INSERT INTO `libros` (`id`, `titulo`, `autor`, `isbn`, `descripcion`, `genero_id`, `creado_por`, `estado`, `fecha_envio`) VALUES
(1, 'Cien años de soledad', 'Gabriel García Márquez', '978-0307474728',
'La historia de la familia Buendía a lo largo de siete generaciones en el pueblo de Macondo, obra cumbre del realismo mágico.', 1, 2, 'publicado', '2026-11-05 10:00:00'),
(2, 'El sabueso de los Baskerville', 'Arthur Conan Doyle', '978-8420665436',
'Sherlock Holmes y el doctor Watson investigan una antigua maldición que amenaza a los herederos de la mansión de los Baskerville.', 4, 2, 'publicado', '2026-11-06 14:20:00'),
(3, 'Orgullo y prejuicio', 'Jane Austen', '978-8491051329',
'Elizabeth Bennet y el señor Darcy tienen que superar sus prejuicios y malentendidos en la Inglaterra del siglo XIX.', 5, 2, 'publicado', '2026-11-07 10:10:00'),
(4, 'Drácula', 'Bram Stoker', '978-8491052081',
'Novela gótica contada a través de cartas y diarios sobre la llegada del conde Drácula desde Transilvania a Inglaterra.', 6, 2, 'publicado', '2026-11-08 11:00:00');

-- ------------------------------------------------------------------------------
-- Reseñas de prueba (valoraciones de 1 a 5 para calcular la media)
-- ------------------------------------------------------------------------------
INSERT INTO `resenas` (`id`, `libro_id`, `usuario_id`, `valoracion`, `texto`, `fecha`) VALUES
(1, 1, 2, 5, 'Una de las mejores lecturas de mi vida. La forma en que García Márquez entrelaza las historias familiares es sublime.', '2026-11-06 18:00:00'),
(2, 3, 2, 5, 'La ironía de Austen y el choque entre Darcy y Elizabeth nunca pasan de moda.', '2026-11-08 12:00:00'),
(3, 4, 2, 4, 'Contada con cartas y diarios, la tensión va creciendo poco a poco. El principio en Transilvania es lo mejor.', '2026-11-12 10:15:00');

-- ------------------------------------------------------------------------------
-- Lista de lecturas del lector de prueba (estados: quiero_leer, leyendo, leido)
-- ------------------------------------------------------------------------------
INSERT INTO `lista_lecturas` (`usuario_id`, `libro_id`, `estado`, `fecha`) VALUES
(2, 1, 'leido', '2026-11-06 18:30:00'),
(2, 3, 'leido', '2026-11-08 12:05:00'),
(2, 4, 'leyendo', '2026-11-09 20:15:00'),
(2, 2, 'quiero_leer', '2026-11-10 09:00:00');
