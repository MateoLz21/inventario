-- =====================================================================
-- Inventario TI - ISOS GROUP / ALLINQODE / ISOS INGENIERIA
-- Fase 0 + Fase 1: base, login, empresas y catálogos
-- Motor compatible: MySQL 5.7+ / MySQL 8 / MariaDB 10.4+
-- Codificación: utf8mb4 / InnoDB
--
-- Importar desde phpMyAdmin:
--   1. Crear/abrir la base de datos inventario (este script la crea si no existe).
--   2. Pestaña Importar > elegir este archivo > Continuar.
--
-- En cPanel la base suele llamarse usuario_inventario y ya existe. En ese caso,
-- comenta las líneas "CREATE DATABASE" y "USE" y ejecuta el script sobre la base
-- que hayas seleccionado en phpMyAdmin.
--
-- Credenciales iniciales:
--   Correo:     admin@isosgroupsac.com
--   Contraseña: Admin2027!
--   Cambiar la contraseña después del primer ingreso.
--
-- ADVERTENCIA: este script elimina las tablas si ya existen.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `inventario`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `inventario`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `configuracion`;
DROP TABLE IF EXISTS `tareas_catalogo`;
DROP TABLE IF EXISTS `reglas_mantenimiento`;
DROP TABLE IF EXISTS `secuencias_codigo`;
DROP TABLE IF EXISTS `tipos_equipo`;
DROP TABLE IF EXISTS `empleados`;
DROP TABLE IF EXISTS `ubicaciones`;
DROP TABLE IF EXISTS `areas`;
DROP TABLE IF EXISTS `empresas`;
DROP TABLE IF EXISTS `failed_jobs`;
DROP TABLE IF EXISTS `job_batches`;
DROP TABLE IF EXISTS `jobs`;
DROP TABLE IF EXISTS `cache_locks`;
DROP TABLE IF EXISTS `cache`;
DROP TABLE IF EXISTS `sessions`;
DROP TABLE IF EXISTS `password_reset_tokens`;
DROP TABLE IF EXISTS `users`;

-- ---------------------------------------------------------------------
-- Autenticación y sesiones
-- ---------------------------------------------------------------------
CREATE TABLE `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `email_verified_at` TIMESTAMP NULL DEFAULT NULL,
    `password` VARCHAR(255) NOT NULL,
    `ultimo_acceso` TIMESTAMP NULL DEFAULT NULL,
    `remember_token` VARCHAR(100) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_reset_tokens` (
    `email` VARCHAR(255) NOT NULL,
    `token` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sessions` (
    `id` VARCHAR(255) NOT NULL,
    `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `ip_address` VARCHAR(45) NULL DEFAULT NULL,
    `user_agent` TEXT NULL DEFAULT NULL,
    `payload` LONGTEXT NOT NULL,
    `last_activity` INT NOT NULL,
    PRIMARY KEY (`id`),
    KEY `sessions_user_id_index` (`user_id`),
    KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Cache, colas y trabajos (coherentes con .env: CACHE_STORE=database,
-- SESSION_DRIVER=database, QUEUE_CONNECTION=database)
-- ---------------------------------------------------------------------
CREATE TABLE `cache` (
    `key` VARCHAR(255) NOT NULL,
    `value` MEDIUMTEXT NOT NULL,
    `expiration` INT NOT NULL,
    PRIMARY KEY (`key`),
    KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache_locks` (
    `key` VARCHAR(255) NOT NULL,
    `owner` VARCHAR(255) NOT NULL,
    `expiration` INT NOT NULL,
    PRIMARY KEY (`key`),
    KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jobs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `queue` VARCHAR(255) NOT NULL,
    `payload` LONGTEXT NOT NULL,
    `attempts` TINYINT UNSIGNED NOT NULL,
    `reserved_at` INT UNSIGNED NULL DEFAULT NULL,
    `available_at` INT UNSIGNED NOT NULL,
    `created_at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id`),
    KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `job_batches` (
    `id` VARCHAR(255) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `total_jobs` INT NOT NULL,
    `pending_jobs` INT NOT NULL,
    `failed_jobs` INT NOT NULL,
    `failed_job_ids` LONGTEXT NOT NULL,
    `options` MEDIUMTEXT NULL DEFAULT NULL,
    `cancelled_at` INT NULL DEFAULT NULL,
    `created_at` INT NOT NULL,
    `finished_at` INT NULL DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `failed_jobs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `uuid` VARCHAR(255) NOT NULL,
    `connection` TEXT NOT NULL,
    `queue` TEXT NOT NULL,
    `payload` LONGTEXT NOT NULL,
    `exception` LONGTEXT NOT NULL,
    `failed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Fase 1: empresas y catálogos
-- ---------------------------------------------------------------------
CREATE TABLE `empresas` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(120) NOT NULL,
    `siglas` VARCHAR(4) NOT NULL,
    `razon_social` VARCHAR(160) NULL DEFAULT NULL,
    `ruc` VARCHAR(20) NULL DEFAULT NULL,
    `logo_path` VARCHAR(255) NULL DEFAULT NULL,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `empresas_nombre_unique` (`nombre`),
    UNIQUE KEY `empresas_siglas_unique` (`siglas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `areas` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `empresa_id` BIGINT UNSIGNED NOT NULL,
    `nombre` VARCHAR(120) NOT NULL,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `areas_empresa_id_nombre_unique` (`empresa_id`, `nombre`),
    CONSTRAINT `areas_empresa_id_foreign`
        FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ubicaciones` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `empresa_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `nombre` VARCHAR(120) NOT NULL,
    `tipo` ENUM('oficina','almacen','remoto','datacenter','otro') NOT NULL DEFAULT 'oficina',
    `direccion` VARCHAR(200) NULL DEFAULT NULL,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `ubicaciones_empresa_id_foreign` (`empresa_id`),
    CONSTRAINT `ubicaciones_empresa_id_foreign`
        FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `empleados` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `empresa_id` BIGINT UNSIGNED NOT NULL,
    `area_id` BIGINT UNSIGNED NOT NULL,
    `nombres` VARCHAR(120) NOT NULL,
    `documento` VARCHAR(20) NULL DEFAULT NULL,
    `email` VARCHAR(160) NULL DEFAULT NULL,
    `telefono` VARCHAR(30) NULL DEFAULT NULL,
    `domicilio` VARCHAR(200) NULL DEFAULT NULL,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `empleados_empresa_id_foreign` (`empresa_id`),
    KEY `empleados_area_id_foreign` (`area_id`),
    CONSTRAINT `empleados_empresa_id_foreign`
        FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `empleados_area_id_foreign`
        FOREIGN KEY (`area_id`) REFERENCES `areas` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tipos_equipo` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `prefijo` VARCHAR(3) NOT NULL,
    `nombre` VARCHAR(60) NOT NULL,
    `categoria` ENUM('computo','periferico','energia','red','otro') NOT NULL,
    `es_periferico` TINYINT(1) NOT NULL DEFAULT 0,
    `formato_ticket` ENUM('pequeno','grande') NOT NULL DEFAULT 'grande',
    `lleva_mantenimiento` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `tipos_equipo_prefijo_unique` (`prefijo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `secuencias_codigo` (
    `empresa_id` BIGINT UNSIGNED NOT NULL,
    `tipo_id` BIGINT UNSIGNED NOT NULL,
    `ultimo_numero` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`empresa_id`, `tipo_id`),
    KEY `secuencias_codigo_tipo_id_foreign` (`tipo_id`),
    CONSTRAINT `secuencias_codigo_empresa_id_foreign`
        FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `secuencias_codigo_tipo_id_foreign`
        FOREIGN KEY (`tipo_id`) REFERENCES `tipos_equipo` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reglas_mantenimiento` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `tipo_id` BIGINT UNSIGNED NOT NULL,
    `modalidad` ENUM('oficina','remoto','almacen') NOT NULL,
    `frecuencia_meses` TINYINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `reglas_mantenimiento_tipo_id_modalidad_unique` (`tipo_id`, `modalidad`),
    CONSTRAINT `reglas_mantenimiento_tipo_id_foreign`
        FOREIGN KEY (`tipo_id`) REFERENCES `tipos_equipo` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tareas_catalogo` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(120) NOT NULL,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `tareas_catalogo_nombre_unique` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `configuracion` (
    `clave` VARCHAR(80) NOT NULL,
    `valor` TEXT NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Datos iniciales: empresas
-- ---------------------------------------------------------------------
INSERT INTO `empresas` (`id`, `nombre`, `siglas`, `razon_social`, `ruc`, `logo_path`, `activo`, `created_at`, `updated_at`) VALUES
(1, 'ISOS GROUP', 'IS', 'ISOS GROUP SAC', NULL, NULL, 1, NOW(), NOW()),
(2, 'ALLINQODE', 'AL', 'ALLINQODE SAC', NULL, NULL, 1, NOW(), NOW()),
(3, 'ISOS INGENIERIA', 'IN', 'ISOS INGENIERIA SAC', NULL, NULL, 1, NOW(), NOW());

-- ---------------------------------------------------------------------
-- Datos iniciales: tipos de equipo
-- ---------------------------------------------------------------------
INSERT INTO `tipos_equipo` (`id`, `prefijo`, `nombre`, `categoria`, `es_periferico`, `formato_ticket`, `lleva_mantenimiento`, `created_at`, `updated_at`) VALUES
(1,  'PC',  'PC de escritorio',  'computo',    0, 'grande',  1, NOW(), NOW()),
(2,  'LAP', 'Laptop',            'computo',    0, 'grande',  1, NOW(), NOW()),
(3,  'MON', 'Monitor',           'periferico', 1, 'pequeno', 0, NOW(), NOW()),
(4,  'MOU', 'Mouse',             'periferico', 1, 'pequeno', 0, NOW(), NOW()),
(5,  'TEC', 'Teclado',           'periferico', 1, 'pequeno', 0, NOW(), NOW()),
(6,  'AUR', 'Auriculares',       'periferico', 1, 'pequeno', 0, NOW(), NOW()),
(7,  'EST', 'Estabilizador',     'energia',    0, 'pequeno', 0, NOW(), NOW()),
(8,  'SUP', 'Supresor de picos', 'energia',    0, 'pequeno', 0, NOW(), NOW()),
(9,  'EXT', 'Extensión',         'energia',    0, 'pequeno', 0, NOW(), NOW()),
(10, 'CAB', 'Cable de red',      'red',        0, 'pequeno', 0, NOW(), NOW()),
(11, 'SWI', 'Switch',            'red',        0, 'grande',  1, NOW(), NOW()),
(12, 'APO', 'Access point',      'red',        0, 'grande',  1, NOW(), NOW()),
(13, 'ROU', 'Router',            'red',        0, 'grande',  0, NOW(), NOW()),
(14, 'CAM', 'Cámara',            'red',        0, 'grande',  0, NOW(), NOW()),
(15, 'UPS', 'UPS',               'energia',    0, 'grande',  1, NOW(), NOW()),
(16, 'SRV', 'Servidor',          'computo',    0, 'grande',  1, NOW(), NOW()),
(17, 'OTR', 'Otro',              'otro',       0, 'pequeno', 0, NOW(), NOW());

-- ---------------------------------------------------------------------
-- Datos iniciales: reglas de mantenimiento (meses)
-- ---------------------------------------------------------------------
INSERT INTO `reglas_mantenimiento` (`tipo_id`, `modalidad`, `frecuencia_meses`, `created_at`, `updated_at`) VALUES
-- PC
(1, 'oficina', 3, NOW(), NOW()),
(1, 'remoto',  4, NOW(), NOW()),
(1, 'almacen', 3, NOW(), NOW()),
-- Laptop
(2, 'oficina', 3, NOW(), NOW()),
(2, 'remoto',  4, NOW(), NOW()),
(2, 'almacen', 3, NOW(), NOW()),
-- Estabilizador
(7, 'oficina', 6, NOW(), NOW()),
(7, 'remoto',  6, NOW(), NOW()),
(7, 'almacen', 6, NOW(), NOW()),
-- Switch
(11, 'oficina', 6, NOW(), NOW()),
(11, 'remoto',  6, NOW(), NOW()),
(11, 'almacen', 6, NOW(), NOW()),
-- Access point
(12, 'oficina', 6, NOW(), NOW()),
(12, 'remoto',  6, NOW(), NOW()),
(12, 'almacen', 6, NOW(), NOW()),
-- Router
(13, 'oficina', 6, NOW(), NOW()),
(13, 'remoto',  6, NOW(), NOW()),
(13, 'almacen', 6, NOW(), NOW()),
-- Cámara
(14, 'oficina', 6, NOW(), NOW()),
(14, 'remoto',  6, NOW(), NOW()),
(14, 'almacen', 6, NOW(), NOW()),
-- UPS
(15, 'oficina', 6, NOW(), NOW()),
(15, 'remoto',  6, NOW(), NOW()),
(15, 'almacen', 6, NOW(), NOW()),
-- Servidor
(16, 'oficina', 3, NOW(), NOW()),
(16, 'remoto',  3, NOW(), NOW()),
(16, 'almacen', 3, NOW(), NOW());

-- ---------------------------------------------------------------------
-- Datos iniciales: tareas de mantenimiento
-- ---------------------------------------------------------------------
INSERT INTO `tareas_catalogo` (`nombre`, `activo`, `created_at`, `updated_at`) VALUES
('Limpieza interna', 1, NOW(), NOW()),
('Cambio de pasta térmica', 1, NOW(), NOW()),
('Actualización de sistema', 1, NOW(), NOW()),
('Revisión de batería', 1, NOW(), NOW()),
('Revisión de hardware', 1, NOW(), NOW()),
('Revisión de red', 1, NOW(), NOW());

-- ---------------------------------------------------------------------
-- Datos iniciales: configuración
-- ---------------------------------------------------------------------
INSERT INTO `configuracion` (`clave`, `valor`, `created_at`, `updated_at`) VALUES
('dias_aviso', '15', NOW(), NOW()),
('max_mantenimientos_dia', '2', NOW(), NOW()),
('inactividad_minutos', '30', NOW(), NOW()),
('etiqueta_pequena', '30x10', NOW(), NOW()),
('etiqueta_grande', '50x30', NOW(), NOW()),
('margen_a4', '10', NOW(), NOW());

-- ---------------------------------------------------------------------
-- Usuario administrador inicial
-- Correo: admin@isosgroupsac.com
-- Contraseña: Admin2027!
-- Hash bcrypt (cost 12). Cambiar la contraseña después del primer ingreso.
-- ---------------------------------------------------------------------
INSERT INTO `users` (`id`, `nombre`, `email`, `email_verified_at`, `password`, `ultimo_acceso`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Administrador General de TI', 'admin@isosgroupsac.com', NOW(),
 '$2y$12$nHiFMsVY7qdYk2Wyud3e6O9ZvuMB88kgl7ckLvYguZWuw50n.63nW', NULL, NULL, NOW(), NOW());

-- Fin del script.
