-- Suizo-Web 1.0.3. Ejecutar UNA vez, con respaldo previo, antes de actualizar el codigo.
-- Los registros anteriores conservan su comportamiento como Tipo B.
-- No modifica cupos, consumos ni estados; no genera cupos masivos.
USE bdhospital;
ALTER TABLE suizo_permisos
 ADD COLUMN tipo_permiso CHAR(1) NOT NULL DEFAULT 'B' AFTER agente_id;
