-- Qué textos libres leyó la persona a cargo antes de que los vea un visitante: el título, la fuente y el enlace de un
-- registro, y la descripción de un suceso, de una colección y de un apellido (con su origen). Opción C de
-- EVALUACION-DE-IMPACTO.md, decidida el 24 de diciembre de 2026.
--
-- Un texto se muestra solo con revisado_publico y con una revisión posterior al último cambio de la fila
-- (actualizado_en, migración 010): quien cambia el contenido pone esa fecha, y con eso el texto vuelve a la cola de /0/5/.
-- Leído y dejado sin publicar es revisado_en con revisado_publico = FALSE: sale de la cola y sigue oculto.
--
-- Todo lo que ya existe queda sin revisar, a propósito: nadie lo leyó con esta pregunta.
ALTER TABLE registros ADD COLUMN revisado_en TIMESTAMP;
ALTER TABLE registros ADD COLUMN revisado_publico BOOLEAN NOT NULL DEFAULT FALSE;
ALTER TABLE sucesos ADD COLUMN revisado_en TIMESTAMP;
ALTER TABLE sucesos ADD COLUMN revisado_publico BOOLEAN NOT NULL DEFAULT FALSE;
ALTER TABLE colecciones ADD COLUMN revisado_en TIMESTAMP;
ALTER TABLE colecciones ADD COLUMN revisado_publico BOOLEAN NOT NULL DEFAULT FALSE;
ALTER TABLE grupos ADD COLUMN revisado_en TIMESTAMP;
ALTER TABLE grupos ADD COLUMN revisado_publico BOOLEAN NOT NULL DEFAULT FALSE;
