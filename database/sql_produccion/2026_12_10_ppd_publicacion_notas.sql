-- Fechas de publicación de notas PPD (una por semestre: Ciclo I / Ciclo II).
-- Equivale a la migración 2026_12_10_000001_add_publicacion_notas_to_periodo_actual_ppds_table.
-- Correr ANTES de subir el código. Los períodos existentes quedan publicados desde hoy (nadie deja de ver lo que ya veía).
SET NAMES utf8mb4;

ALTER TABLE `periodo_actual_ppds`
  ADD COLUMN `publicacion_notas_1` date NULL DEFAULT NULL AFTER `semestre_matricula`,
  ADD COLUMN `publicacion_notas_2` date NULL DEFAULT NULL AFTER `publicacion_notas_1`;

UPDATE `periodo_actual_ppds` SET `publicacion_notas_1` = CURDATE(), `publicacion_notas_2` = CURDATE();

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_10_000001_add_publicacion_notas_to_periodo_actual_ppds_table', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`;
