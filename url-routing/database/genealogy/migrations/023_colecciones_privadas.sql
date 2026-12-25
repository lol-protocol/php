-- Un árbol nuevo nace privado: quien lo guarda sin decir nada (una importación, por ejemplo) no lo publica. Se publica en
-- su página de edición, /{id}/2/. Opción E de EVALUACION-DE-IMPACTO.md, decidida el 24 de diciembre de 2026.
--
-- Los árboles que ya existen quedan como estaban: el que era público sigue público.
--
-- SQLite no sabe cambiar el valor por omisión de una columna, así que se hace una nueva con el mismo nombre y se copia lo
-- que decía la anterior. DROP COLUMN necesita SQLite 3.35 o más (2021).
ALTER TABLE colecciones RENAME COLUMN publica TO publica_anterior;
ALTER TABLE colecciones ADD COLUMN publica BOOLEAN NOT NULL DEFAULT FALSE;
UPDATE colecciones SET publica = publica_anterior;
ALTER TABLE colecciones DROP COLUMN publica_anterior;
