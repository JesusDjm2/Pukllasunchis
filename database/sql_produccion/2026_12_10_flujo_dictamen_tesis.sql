-- Migración equivalente a 2026_12_10_000002_add_flujo_dictamen_to_titulacion_tesis_table.php
ALTER TABLE titulacion_tesis
    ADD COLUMN flujo_dictamen LONGTEXT NULL AFTER enlaces_dictamen;
