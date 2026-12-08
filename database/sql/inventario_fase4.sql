-- =====================================================================
-- Inventario TI - ISOS GROUP / ALLINQODE / ISOS INGENIERIA
-- Fase 4: entregas, devoluciones, transferencias y actas
-- Motor compatible: MySQL 5.7+ / MySQL 8 / MariaDB 10.4+
-- Codificacion: utf8mb4 / InnoDB
--
-- IMPORTANTE:
--   * Este script es INCREMENTAL para una base que ya tiene hasta la Fase 3.
--   * Re-ejecutarlo elimina y vuelve a crear las tres tablas de movimientos.
--     Perderas las entregas, devoluciones, transferencias y actas registradas.
--   * No crea ni selecciona la base de datos. En phpMyAdmin selecciona la
--     base antes de importar; en cPanel la base ya existe.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `asignaciones`;
DROP TABLE IF EXISTS `movimiento_detalle`;
DROP TABLE IF EXISTS `movimientos`;

-- ---------------------------------------------------------------------
-- Movimientos: entrega, devolucion, traslado o transferencia
-- ---------------------------------------------------------------------
CREATE TABLE `movimientos` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `folio` VARCHAR(20) NOT NULL,
    `tipo` ENUM('entrega', 'devolucion', 'traslado', 'transferencia') NOT NULL,
    `fecha` DATE NOT NULL,
    `empresa_id` BIGINT UNSIGNED NOT NULL,
    `empresa_destino_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `empleado_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `area_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `ubicacion_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `observaciones` TEXT NULL DEFAULT NULL,
    `acta_firmada` TINYINT(1) NOT NULL DEFAULT 0,
    `fecha_firma` DATE NULL DEFAULT NULL,
    `archivo_fisico` VARCHAR(150) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `movimientos_folio_unique` (`folio`),
    KEY `movimientos_empresa_id_tipo_fecha_index` (`empresa_id`, `tipo`, `fecha`),
    KEY `movimientos_empleado_id_fecha_index` (`empleado_id`, `fecha`),
    KEY `movimientos_acta_firmada_index` (`acta_firmada`),
    CONSTRAINT `movimientos_empresa_id_foreign` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `movimientos_empresa_destino_id_foreign` FOREIGN KEY (`empresa_destino_id`) REFERENCES `empresas` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `movimientos_empleado_id_foreign` FOREIGN KEY (`empleado_id`) REFERENCES `empleados` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `movimientos_area_id_foreign` FOREIGN KEY (`area_id`) REFERENCES `areas` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `movimientos_ubicacion_id_foreign` FOREIGN KEY (`ubicacion_id`) REFERENCES `ubicaciones` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Detalle de equipos incluidos en cada movimiento
-- ---------------------------------------------------------------------
CREATE TABLE `movimiento_detalle` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `movimiento_id` BIGINT UNSIGNED NOT NULL,
    `equipo_id` BIGINT UNSIGNED NOT NULL,
    `condicion` ENUM('bueno', 'con_defecto', 'inservible') NOT NULL DEFAULT 'bueno',
    `observacion` TEXT NULL DEFAULT NULL,
    `codigo_anterior` VARCHAR(16) NULL DEFAULT NULL,
    `codigo_nuevo` VARCHAR(16) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `movimiento_detalle_movimiento_id_equipo_id_unique` (`movimiento_id`, `equipo_id`),
    KEY `movimiento_detalle_equipo_id_index` (`equipo_id`),
    CONSTRAINT `movimiento_detalle_movimiento_id_foreign` FOREIGN KEY (`movimiento_id`) REFERENCES `movimientos` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `movimiento_detalle_equipo_id_foreign` FOREIGN KEY (`equipo_id`) REFERENCES `equipos` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Asignaciones: una abierta por equipo; se cierra con la devolucion
-- ---------------------------------------------------------------------
CREATE TABLE `asignaciones` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `equipo_id` BIGINT UNSIGNED NOT NULL,
    `empleado_id` BIGINT UNSIGNED NOT NULL,
    `movimiento_entrega_id` BIGINT UNSIGNED NOT NULL,
    `movimiento_devolucion_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `fecha_entrega` DATE NOT NULL,
    `fecha_devolucion` DATE NULL DEFAULT NULL,
    `acepta_defecto` TINYINT(1) NOT NULL DEFAULT 0,
    `nota_condicion` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `asignaciones_equipo_id_fecha_devolucion_index` (`equipo_id`, `fecha_devolucion`),
    KEY `asignaciones_empleado_id_fecha_devolucion_index` (`empleado_id`, `fecha_devolucion`),
    KEY `asignaciones_movimiento_entrega_id_index` (`movimiento_entrega_id`),
    KEY `asignaciones_movimiento_devolucion_id_index` (`movimiento_devolucion_id`),
    CONSTRAINT `asignaciones_equipo_id_foreign` FOREIGN KEY (`equipo_id`) REFERENCES `equipos` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `asignaciones_empleado_id_foreign` FOREIGN KEY (`empleado_id`) REFERENCES `empleados` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `asignaciones_movimiento_entrega_id_foreign` FOREIGN KEY (`movimiento_entrega_id`) REFERENCES `movimientos` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `asignaciones_movimiento_devolucion_id_foreign` FOREIGN KEY (`movimiento_devolucion_id`) REFERENCES `movimientos` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- Fin del script de la Fase 4.
