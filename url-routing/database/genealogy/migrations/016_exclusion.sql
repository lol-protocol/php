-- Exclusiones: una persona que pidió (ella, un familiar directo si ya murió, o su apoderado) no ser conectada ni
-- mostrada. Solo una exclusión 'activa' oculta a la persona (Privacidad::sqlExcluida()): una pendiente, una rechazada
-- o una revocada no. Es el mismo esquema que el módulo personas-especiales/ (sus migraciones 001 a 004), en su versión
-- portable (SQLite y PostgreSQL): si cambias una columna o un valor permitido, cámbialo también allí. Ver
-- personas-especiales/docs/INTEGRACION.md.
--
-- No guarda categorías de la persona (religión, origen, pertenencia a un grupo): motivo y razón son listas cerradas.
-- Sin REFERENCES personas: como pedidos_retiro, que tampoco la lleva, para que borrar o fusionar una persona no
-- falle por una exclusión. Bloquear la fusión de una excluida falta: está en personas-especiales/docs/INTEGRACION.md.
CREATE TABLE exclusion (
    id TEXT PRIMARY KEY CHECK (length(trim(id)) BETWEEN 1 AND 64),
    persona_id BIGINT NOT NULL CHECK (persona_id > 0),
    solicitante TEXT NOT NULL CHECK (solicitante IN ('persona', 'familiar_fallecido', 'apoderado')),
    motivo TEXT NOT NULL CHECK (motivo IN ('privacidad_personal', 'seguridad', 'asociacion_con_familiar', 'otro')),
    prueba TEXT CHECK (prueba IS NULL OR length(trim(prueba)) BETWEEN 1 AND 1000),
    razon TEXT CHECK (razon IS NULL OR razon IN ('sin_prueba_suficiente', 'no_corresponde', 'duplicada', 'otra')),
    estado TEXT NOT NULL CHECK (estado IN ('pendiente', 'activa', 'rechazada', 'revocada')),
    creada_en TIMESTAMP NOT NULL,
    cambiada_en TIMESTAMP NOT NULL,
    CHECK (cambiada_en >= creada_en),
    -- Cada estado lleva lo que le corresponde: la prueba con la que se verificó (activa, revocada) o la razón del rechazo.
    CHECK (
           (estado = 'pendiente' AND prueba IS NULL AND razon IS NULL)
        OR (estado IN ('activa', 'revocada') AND prueba IS NOT NULL AND razon IS NULL)
        OR (estado = 'rechazada' AND prueba IS NULL AND razon IS NOT NULL)
    )
);

-- Las exclusiones que hoy aplican a una persona: lo que mira cada consulta de privacidad.
CREATE INDEX exclusion_persona_activa ON exclusion (persona_id) WHERE estado = 'activa';
