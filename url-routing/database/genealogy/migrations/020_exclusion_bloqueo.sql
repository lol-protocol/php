-- El bloqueo temporal de una solicitud de exclusión: ocultar a la persona mientras se resuelve (arts. 8 ter y 11 de la
-- Ley 19.628, modificada por la 21.719; ver CUMPLIMIENTO-LEY-21719.md en la raíz). Decidido el 24 de diciembre de 2026.
--
-- Dos pasos: quien pide lo marca en el formulario (pedido_en) y el revisor lo aplica cuando comprobó quién es
-- (aplicado_en, con qué vio y quién lo aplicó). Pedirlo no oculta nada: si no, cualquiera ocultaría a un tercero.
-- Oculta solo mientras la solicitud sigue 'pendiente' (Privacidad::sqlExcluida()): verificarla o rechazarla lo termina
-- sin tocar esta tabla, que queda como su propio registro.
--
-- Va aparte, y no como un estado más de `exclusion`, para no cambiar sus CHECK ni los del historial, que SQLite solo
-- cambia rehaciendo la tabla.
CREATE TABLE exclusion_bloqueo (
    exclusion_id TEXT PRIMARY KEY REFERENCES exclusion (id),
    pedido_en TIMESTAMP NOT NULL,
    aplicado_en TIMESTAMP,
    prueba TEXT CHECK (prueba IS NULL OR length(trim(prueba)) BETWEEN 1 AND 1000),
    actor TEXT CHECK (actor IS NULL OR length(trim(actor)) BETWEEN 1 AND 64),
    CHECK (
           (aplicado_en IS NULL AND prueba IS NULL AND actor IS NULL)
        OR (aplicado_en IS NOT NULL AND prueba IS NOT NULL AND actor IS NOT NULL)
    )
);
