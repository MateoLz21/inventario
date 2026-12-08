-- =====================================================================
-- Inventario TI - ISOS GROUP / ALLINQODE / ISOS INGENIERIA
-- Fase 3: etiquetas y registro de impresiones
-- Motor compatible: MySQL 5.7+ / MySQL 8 / MariaDB 10.4+
-- Codificacion: utf8mb4 / InnoDB
--
-- IMPORTANTE:
--   * Este script es INCREMENTAL para una base que ya tiene las Fases 1 y 2.
--   * Si haces una instalacion nueva, importa inventario_fase1.sql,
--     luego inventario_fase2.sql y finalmente este archivo.
--   * Re-ejecutarlo elimina y vuelve a crear SOLO la tabla de etiquetas
--     impresas (perderas el registro de impresiones, no los equipos).
--   * No crea ni selecciona la base de datos. En phpMyAdmin selecciona la
--     base antes de importar; en cPanel la base ya existe.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `tickets_impresos`;

-- ---------------------------------------------------------------------
-- Historial de etiquetas impresas
-- ---------------------------------------------------------------------
CREATE TABLE `tickets_impresos` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `equipo_id` BIGINT UNSIGNED NOT NULL,
    `formato` ENUM('pequeno', 'grande') NOT NULL,
    `codigo_impreso` VARCHAR(16) NOT NULL,
    `fecha_ticket` DATE NOT NULL,
    `fecha_mant_programado` DATE NULL DEFAULT NULL,
    `fecha_mant_proximo` DATE NULL DEFAULT NULL,
    `motivo_reimpresion` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `tickets_impresos_equipo_id_formato_fecha_ticket_index` (`equipo_id`, `formato`, `fecha_ticket`),
    CONSTRAINT `tickets_impresos_equipo_id_foreign` FOREIGN KEY (`equipo_id`) REFERENCES `equipos` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- Fin del script de la Fase 3.
