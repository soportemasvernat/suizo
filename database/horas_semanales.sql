-- Resumen semanal de fichajes. Compatible con MySQL 5.5.
-- Ejecutar TODO el archivo en la MISMA conexion.
-- Solo lee logreloj; crea y elimina tablas TEMPORALES de esta sesion.
-- Requiere permiso CREATE TEMPORARY TABLES.
--
-- Empareja por dia 1-2, 3-4, etc., ignorando tipo I/O.
-- Las marcas sobrantes no suman horas y se informan.
-- No reasigna fichajes de madrugada al dia anterior.
-- OK no implica cumplimiento de 35 horas ni ausencia de dias sin fichajes.
-- No aplica automaticamente licencias/feriados ni distingue estimaciones.
-- Para agente 2, eliminar/corregir previamente las marcas de la licencia
-- del 19/01/2026 al 31/01/2026 si aun estan presentes.
-- Alcance del generador: hasta 1000 semanas. Desde debe ser <= Hasta.

-- PARAMETROS: ambas fechas incluidas.
SET @desde  = DATE('2026-01-01');
SET @hasta  = DATE('2026-09-15');
SET @agente = 2;

DROP TEMPORARY TABLE IF EXISTS tmp_as_marcas;
DROP TEMPORARY TABLE IF EXISTS tmp_as_marcas_copia;
DROP TEMPORARY TABLE IF EXISTS tmp_as_orden;
DROP TEMPORARY TABLE IF EXISTS tmp_as_orden_copia;
DROP TEMPORARY TABLE IF EXISTS tmp_as_diario;

-- 1. Copiar las marcas en orden cronologico.
CREATE TEMPORARY TABLE tmp_as_marcas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL,
    fechayhora DATETIME NOT NULL,
    tipo VARCHAR(5) NULL,
    KEY ix_fecha_id (fecha, id)
);

INSERT INTO tmp_as_marcas (fecha, fechayhora, tipo)
SELECT DATE(fechayhora), fechayhora, tipo
FROM logreloj
WHERE codleg = @agente
  AND fechayhora >= CAST(@desde AS DATE)
  AND fechayhora < DATE_ADD(CAST(@hasta AS DATE), INTERVAL 1 DAY)
ORDER BY fechayhora, tipoCarga;

CREATE TEMPORARY TABLE tmp_as_marcas_copia LIKE tmp_as_marcas;
INSERT INTO tmp_as_marcas_copia SELECT * FROM tmp_as_marcas;

-- 2. Numerar dentro de cada dia sin funciones de ventana.
-- COUNT evita asumir que los identificadores AUTO_INCREMENT son contiguos.
CREATE TEMPORARY TABLE tmp_as_orden AS
SELECT
    a.fecha,
    a.fechayhora,
    COUNT(*) AS posicion
FROM tmp_as_marcas a
JOIN tmp_as_marcas_copia b
  ON b.fecha = a.fecha
 AND b.id <= a.id
GROUP BY a.id, a.fecha, a.fechayhora;

ALTER TABLE tmp_as_orden
ADD INDEX ix_fecha_posicion (fecha, posicion);

CREATE TEMPORARY TABLE tmp_as_orden_copia LIKE tmp_as_orden;
INSERT INTO tmp_as_orden_copia SELECT * FROM tmp_as_orden;

-- 3. Sumar pares completos de cada dia.
CREATE TEMPORARY TABLE tmp_as_diario AS
SELECT
    a.fecha,
    SUM(CASE WHEN b.posicion IS NULL THEN 1 ELSE 2 END)
        AS cantidad_marcas,
    SUM(
        CASE WHEN b.posicion IS NOT NULL
             THEN TIMESTAMPDIFF(SECOND, a.fechayhora, b.fechayhora)
             ELSE 0 END
    ) AS segundos,
    SUM(CASE WHEN b.posicion IS NULL THEN 1 ELSE 0 END)
        AS marcas_sin_pareja,
    SUM(
        CASE WHEN TIMESTAMPDIFF(SECOND, a.fechayhora, b.fechayhora) > 43200
             THEN 1 ELSE 0 END
    ) AS tramos_mayores_12h
FROM tmp_as_orden a
LEFT JOIN tmp_as_orden_copia b
  ON b.fecha = a.fecha
 AND b.posicion = a.posicion + 1
WHERE MOD(a.posicion, 2) = 1
GROUP BY a.fecha;

ALTER TABLE tmp_as_diario ADD PRIMARY KEY (fecha);

-- 4. Semanas de lunes a domingo; primera y ultima recortadas al periodo.
SELECT
    @agente AS agente,
    CAST(w.lunes AS DATE) AS inicio_semana,
    CASE WHEN CAST(w.lunes AS DATE) < CAST(@desde AS DATE) THEN CAST(@desde AS DATE) ELSE CAST(w.lunes AS DATE) END AS desde,
    CASE WHEN DATE_ADD(CAST(w.lunes AS DATE), INTERVAL 6 DAY) > CAST(@hasta AS DATE) THEN CAST(@hasta AS DATE) ELSE DATE_ADD(CAST(w.lunes AS DATE), INTERVAL 6 DAY) END AS hasta,
    COALESCE(SUM(d.cantidad_marcas), 0) AS cantidad_marcas,
    COUNT(d.fecha) AS dias_con_marcas,
    SEC_TO_TIME(COALESCE(SUM(d.segundos), 0)) AS horas_semanales,
    ROUND(COALESCE(SUM(d.segundos), 0) / 3600, 2) AS horas_decimales,
    COALESCE(SUM(d.marcas_sin_pareja), 0) AS marcas_sin_pareja,
    COALESCE(SUM(d.tramos_mayores_12h), 0) AS tramos_mayores_12h,
    CASE
        WHEN COUNT(d.fecha) = 0 THEN 'SIN FICHAJES'
        WHEN SUM(d.marcas_sin_pareja) > 0 THEN 'FALTA UN FICHAJE DE I/O'
        WHEN SUM(d.tramos_mayores_12h) > 0 THEN 'REVISAR HORARIOS'
        ELSE 'OK'
    END AS estado,
    GROUP_CONCAT(
        CASE WHEN d.marcas_sin_pareja > 0
             THEN DATE_FORMAT(d.fecha, '%d/%m/%Y') END
        ORDER BY d.fecha SEPARATOR ', '
    ) AS dias_incompletos,
    GROUP_CONCAT(
        CASE WHEN d.tramos_mayores_12h > 0
             THEN DATE_FORMAT(d.fecha, '%d/%m/%Y') END
        ORDER BY d.fecha SEPARATOR ', '
    ) AS dias_revisar_horarios,
    CASE
        WHEN CAST(w.lunes AS DATE) < CAST(@desde AS DATE)
          OR DATE_ADD(CAST(w.lunes AS DATE), INTERVAL 6 DAY) > CAST(@hasta AS DATE)
        THEN 'SI' ELSE 'NO'
    END AS semana_recortada
FROM (
    SELECT
        DATE_ADD(
            DATE_SUB(CAST(@desde AS DATE), INTERVAL WEEKDAY(CAST(@desde AS DATE)) DAY),
            INTERVAL (7 * (u.n + 10 * t.n + 100 * c.n)) DAY
        ) AS lunes
    FROM (
        SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2
        UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
        UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8
        UNION ALL SELECT 9
    ) u
    CROSS JOIN (
        SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2
        UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
        UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8
        UNION ALL SELECT 9
    ) t
    CROSS JOIN (
        SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2
        UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
        UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8
        UNION ALL SELECT 9
    ) c
) w
LEFT JOIN tmp_as_diario d
  ON d.fecha >= CAST(w.lunes AS DATE)
 AND d.fecha < DATE_ADD(CAST(w.lunes AS DATE), INTERVAL 7 DAY)
WHERE CAST(@desde AS DATE) <= CAST(@hasta AS DATE)
  AND CAST(w.lunes AS DATE) <= CAST(@hasta AS DATE)
GROUP BY CAST(w.lunes AS DATE)
ORDER BY CAST(w.lunes AS DATE);



