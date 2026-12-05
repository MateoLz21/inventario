-- =====================================================================
-- Inventario TI - ISOS GROUP / ALLINQODE / ISOS INGENIERIA
-- Fase 2: equipos, códigos, mantenimiento programado e historial
-- Motor compatible: MySQL 5.7+ / MySQL 8 / MariaDB 10.4+
-- Codificación: utf8mb4 / InnoDB
--
-- IMPORTANTE:
--   * Este script es INCREMENTAL para una base que ya tiene la Fase 1.
--   * Si haces una instalación nueva, importa primero inventario_fase1.sql
--     y luego este archivo.
--   * Re-ejecutarlo elimina y vuelve a crear SOLO las tablas de la Fase 2
--     (perderás los equipos, códigos, mantenimientos e historial cargados).
--   * No crea ni selecciona la base de datos. En phpMyAdmin selecciona la
--     base antes de importar; en cPanel la base ya existe.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `historial_equipo`;
DROP TABLE IF EXISTS `mantenimientos_programados`;
DROP TABLE IF EXISTS `equipo_codigos`;
DROP TABLE IF EXISTS `equipos`;

-- ---------------------------------------------------------------------
-- Equipos
-- ---------------------------------------------------------------------
CREATE TABLE `equipos` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo` VARCHAR(16) NOT NULL,
    `empresa_id` BIGINT UNSIGNED NOT NULL,
    `tipo_id` BIGINT UNSIGNED NOT NULL,
    `marca` VARCHAR(80) NULL DEFAULT NULL,
    `modelo` VARCHAR(80) NULL DEFAULT NULL,
    `caracteristicas` TEXT NULL DEFAULT NULL,
    `serie` VARCHAR(80) NULL DEFAULT NULL,
    `modalidad` ENUM('oficina', 'remoto', 'almacen') NOT NULL DEFAULT 'oficina',
    `estado` ENUM('asignado', 'en_almacen', 'en_mantenimiento', 'descartado') NOT NULL DEFAULT 'en_almacen',
    `condicion` ENUM('bueno', 'con_defecto', 'inservible') NOT NULL DEFAULT 'bueno',
    `descripcion_defecto` VARCHAR(255) NULL DEFAULT NULL,
    `area_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `ubicacion_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `responsable_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `equipo_padre_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `lleva_mantenimiento` TINYINT(1) NOT NULL DEFAULT 0,
    `frecuencia_meses` TINYINT UNSIGNED NULL DEFAULT NULL,
    `fecha_alta` DATE NOT NULL,
    `fecha_baja` DATE NULL DEFAULT NULL,
    `motivo_baja` VARCHAR(255) NULL DEFAULT NULL,
    `notas` TEXT NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `equipos_codigo_unique` (`codigo`),
    UNIQUE KEY `equipos_serie_unique` (`serie`),
    KEY `equipos_estado_tipo_index` (`estado`, `tipo_id`),
    KEY `equipos_empresa_id_index` (`empresa_id`),
    KEY `equipos_responsable_id_index` (`responsable_id`),
    KEY `equipos_equipo_padre_id_index` (`equipo_padre_id`),
    CONSTRAINT `equipos_empresa_id_foreign` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `equipos_tipo_id_foreign` FOREIGN KEY (`tipo_id`) REFERENCES `tipos_equipo` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `equipos_area_id_foreign` FOREIGN KEY (`area_id`) REFERENCES `areas` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `equipos_ubicacion_id_foreign` FOREIGN KEY (`ubicacion_id`) REFERENCES `ubicaciones` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `equipos_responsable_id_foreign` FOREIGN KEY (`responsable_id`) REFERENCES `empleados` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `equipos_equipo_padre_id_foreign` FOREIGN KEY (`equipo_padre_id`) REFERENCES `equipos` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Historial de códigos de un equipo (transferencias entre empresas)
-- ---------------------------------------------------------------------
CREATE TABLE `equipo_codigos` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `equipo_id` BIGINT UNSIGNED NOT NULL,
    `codigo` VARCHAR(16) NOT NULL,
    `vigente_desde` DATE NOT NULL,
    `vigente_hasta` DATE NULL DEFAULT NULL,
    `motivo` ENUM('alta', 'transferencia') NOT NULL DEFAULT 'alta',
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `equipo_codigos_codigo_index` (`codigo`),
    KEY `equipo_codigos_equipo_id_vigente_hasta_index` (`equipo_id`, `vigente_hasta`),
    CONSTRAINT `equipo_codigos_equipo_id_foreign` FOREIGN KEY (`equipo_id`) REFERENCES `equipos` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Mantenimientos programados por equipo
-- ---------------------------------------------------------------------
CREATE TABLE `mantenimientos_programados` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `equipo_id` BIGINT UNSIGNED NOT NULL,
    `fecha_sugerida` DATE NOT NULL,
    `fecha_programada` DATE NOT NULL,
    `fecha_proxima` DATE NOT NULL,
    `frecuencia_meses` TINYINT UNSIGNED NOT NULL,
    `ajustada_manual` TINYINT(1) NOT NULL DEFAULT 0,
    `estado` ENUM('pendiente', 'realizado', 'omitido') NOT NULL DEFAULT 'pendiente',
    `mantenimiento_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `motivo_cambio` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `mantenimientos_programados_equipo_id_estado_index` (`equipo_id`, `estado`),
    KEY `mantenimientos_programados_fecha_programada_index` (`fecha_programada`),
    CONSTRAINT `mantenimientos_programados_equipo_id_foreign` FOREIGN KEY (`equipo_id`) REFERENCES `equipos` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Hoja de vida del equipo
-- ---------------------------------------------------------------------
CREATE TABLE `historial_equipo` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `equipo_id` BIGINT UNSIGNED NOT NULL,
    `evento` ENUM(
        'alta', 'edicion', 'entrega', 'devolucion', 'mantenimiento',
        'cambio_pieza', 'pieza_instalada', 'pieza_retirada', 'cambio_estado',
        'transferencia', 'cambio_codigo', 'ticket', 'baja'
    ) NOT NULL,
    `detalle` TEXT NOT NULL,
    `referencia_tipo` VARCHAR(40) NULL DEFAULT NULL,
    `referencia_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `fecha_evento` DATETIME NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `historial_equipo_equipo_id_fecha_evento_index` (`equipo_id`, `fecha_evento`),
    CONSTRAINT `historial_equipo_equipo_id_foreign` FOREIGN KEY (`equipo_id`) REFERENCES `equipos` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- Fin del script de la Fase 2.
