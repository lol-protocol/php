-- Una sola solicitud abierta por persona: o espera una decisión (pendiente) o está en vigor (activa), no las dos ni
-- dos veces. El formulario público lo comprueba antes de escribir (ExclusionRepository::abiertaPara()), pero dos envíos
-- a la vez pasan los dos esa comprobación; este índice hace que el segundo falle en la base y no deje la cola con
-- duplicados. Una rechazada o una revocada no cuenta: se puede volver a pedir.
--
-- Índice parcial, que SQLite y PostgreSQL entienden igual. Si ya hubiera dos abiertas para la misma persona, esta
-- migración falla y hay que resolver una a mano (rechazarla como «duplicada») antes de aplicarla. Es el mismo índice
-- que la migración 005 de personas-especiales/.
CREATE UNIQUE INDEX exclusion_una_abierta ON exclusion (persona_id) WHERE estado IN ('pendiente', 'activa');
