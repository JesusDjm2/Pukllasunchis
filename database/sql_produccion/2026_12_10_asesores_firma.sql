-- Asesores de Titulación: firma digital (ruta de la imagen en storage/app/titulacion/firmas).
-- Requiere la columna `orcid` (migración 2026_12_03). Para comprobarla:
--   SHOW COLUMNS FROM titulacion_asesores LIKE 'orcid';
-- Si NO aparece, correr primero:
--   ALTER TABLE titulacion_asesores ADD COLUMN orcid VARCHAR(50) NULL AFTER dni;
--   INSERT INTO migrations (migration, batch) SELECT '2026_12_03_000001_add_orcid_to_titulacion_asesores_table', COALESCE(MAX(batch), 0) + 1 FROM migrations;

ALTER TABLE titulacion_asesores ADD COLUMN firma VARCHAR(255) NULL AFTER orcid;

INSERT INTO migrations (migration, batch)
SELECT '2026_12_10_000003_add_firma_to_titulacion_asesores_table', COALESCE(MAX(batch), 0) + 1 FROM migrations;
