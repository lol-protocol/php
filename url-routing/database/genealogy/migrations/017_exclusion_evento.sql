-- Historial de las exclusiones: quién hizo qué con cada solicitud, y cuándo. Solo se agrega: el código del sitio no
-- edita ni borra filas de aquí (ver «Cómo se protege» abajo). No guarda razones ni pruebas (eso ya está en exclusion);
-- solo el hecho, el actor y la hora. «actor» es un identificador opaco de quien actuó (el propietario, un revisor, o
-- quien pidió); no un nombre, ni nada de la persona.
--
-- Es la versión portable (SQLite y PostgreSQL) de exclusion_evento de personas-especiales/ (su migración 002): mismas
-- columnas y mismos valores de «tipo». Cambia a propósito la clave: aquí (exclusion_id, orden), con orden 1, 2, 3...
-- por solicitud, como pedido_retiro_eventos (migración 005: dos eventos en el mismo segundo no se ordenan por la hora)
-- y sin una identidad que cada motor escribe distinto. Si cambias una columna o un valor permitido, cámbialo también
-- allí. Ver personas-especiales/docs/INTEGRACION.md.
--
-- Cómo se protege: PostgreSQL lo hace con un trigger (en personas-especiales/), pero el Migrator de este sitio parte los
-- scripts por «;» a fin de línea y no admite cuerpos procedurales, y SQLite escribe los triggers de otra manera. Aquí la
-- tabla solo tiene el CHECK de los valores; que nadie edite el historial lo garantizan el repositorio (solo agrega) y
-- su prueba.
CREATE TABLE exclusion_evento (
    exclusion_id TEXT NOT NULL REFERENCES exclusion (id),
    orden INTEGER NOT NULL CHECK (orden > 0),
    tipo TEXT NOT NULL CHECK (tipo IN ('solicitada', 'verificada', 'rechazada', 'revocada')),
    actor TEXT NOT NULL CHECK (length(trim(actor)) BETWEEN 1 AND 64),
    ocurrido_en TIMESTAMP NOT NULL,
    PRIMARY KEY (exclusion_id, orden)
);
