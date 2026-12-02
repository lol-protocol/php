-- Separa la razón de un rechazo de la prueba, y hace que la base exija que cada estado tenga lo que le
-- corresponde. Hasta ahora, al rechazar, la razón se guardaba en la columna `prueba`: una solicitud
-- rechazada tenía una «prueba» que no era una prueba.
--
--   pendiente  -> sin prueba ni razón
--   activa     -> con la prueba con la que se verificó a quien pide; sin razón
--   revocada   -> igual que activa (conserva su prueba)
--   rechazada  -> con la razón del rechazo; sin prueba

ALTER TABLE exclusion
    ADD COLUMN razon TEXT NULL
    CHECK (razon IS NULL OR length(btrim(razon)) BETWEEN 1 AND 1000);

-- Lo que ya estaba guardado: la razón de cada rechazo pasa a su columna.
UPDATE exclusion SET razon = prueba, prueba = NULL WHERE estado = 'rechazada';

-- Si alguna fila anterior no cumple (algo que el código nunca escribió), esta migración falla entera y
-- no deja nada a medias: es mejor enterarse ahora que dejar una solicitud incoherente.
ALTER TABLE exclusion
    ADD CONSTRAINT exclusion_estado_coherente CHECK (
           (estado = 'pendiente' AND prueba IS NULL     AND razon IS NULL)
        OR (estado IN ('activa', 'revocada') AND prueba IS NOT NULL AND razon IS NULL)
        OR (estado = 'rechazada' AND prueba IS NULL     AND razon IS NOT NULL)
    );
