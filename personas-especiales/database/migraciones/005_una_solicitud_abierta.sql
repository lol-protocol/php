-- Una sola solicitud abierta por persona: o espera una decisión (pendiente) o está en vigor (activa), no las dos ni
-- dos veces. Quien llama puede comprobarlo antes de escribir, pero dos solicitudes a la vez pasan las dos esa
-- comprobación; este índice hace que la segunda falle en la base. Una rechazada o una revocada no cuenta: se puede
-- volver a pedir.
--
-- Es el mismo índice que la migración 018 de url-routing/ (database/genealogy/migrations/018_exclusion_una_abierta.sql).
-- Si ya hubiera dos abiertas para la misma persona, esta migración falla y hay que resolver una a mano (rechazarla
-- como «duplicada») antes de aplicarla.
CREATE UNIQUE INDEX exclusion_una_abierta ON exclusion (persona_id) WHERE estado IN ('pendiente', 'activa');
