-- Dos decisiones del 9 de diciembre de 2026.
--
-- 1. La razón de un rechazo pasa de texto libre a una lista cerrada (ver RazonRechazo.php), por lo mismo
--    que el motivo: una columna abierta invita a guardar datos de quien pidió. Lo que ya estaba escrito
--    no se puede clasificar: cada razón que no sea una de la lista pasa a 'otra', y el texto se pierde.
--    Es lo que se quiere (ese texto pudo traer datos que no debían guardarse), no un efecto secundario.
-- 2. persona_id pasa de TEXT a BIGINT, el tipo de personas.id en url-routing/. La comparación es directa
--    y con índice, sin un CAST en cada consulta. Si alguna fila trae un id que no es un número, el
--    ALTER falla y esta migración no deja nada a medias.

ALTER TABLE exclusion DROP CONSTRAINT IF EXISTS exclusion_razon_check;

UPDATE exclusion
   SET razon = CASE WHEN razon IN ('sin_prueba_suficiente', 'no_corresponde', 'duplicada') THEN razon ELSE 'otra' END
 WHERE razon IS NOT NULL;

ALTER TABLE exclusion
    ADD CONSTRAINT exclusion_razon_cerrada
    CHECK (razon IS NULL OR razon IN ('sin_prueba_suficiente', 'no_corresponde', 'duplicada', 'otra'));

ALTER TABLE exclusion DROP CONSTRAINT exclusion_persona_id_check;

ALTER TABLE exclusion ALTER COLUMN persona_id TYPE BIGINT USING persona_id::BIGINT;

ALTER TABLE exclusion
    ADD CONSTRAINT exclusion_persona_id_positivo CHECK (persona_id > 0);
