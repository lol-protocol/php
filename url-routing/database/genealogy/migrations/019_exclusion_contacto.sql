-- El correo de quien pide una exclusión (/q/{id}/), para poder responderle: la ley pide responder por escrito (art. 11
-- de la Ley 19.628, modificada por la 21.719; ver CUMPLIMIENTO-LEY-21719.md en la raíz). Decidido el 24 de diciembre
-- de 2026.
--
-- Va en su propia tabla, y no en `exclusion`, por dos razones: se borra 12 meses después de decidida la solicitud
-- (bin/solicitudes.php --depurar) sin tocar la solicitud ni su historial, y `exclusion` sigue siendo la misma tabla que
-- la de personas-especiales/, que no guarda correos.
--
-- Las solicitudes que ya había no tienen fila aquí: no se les pidió un correo.
CREATE TABLE exclusion_contacto (
    exclusion_id TEXT PRIMARY KEY REFERENCES exclusion (id),
    correo TEXT NOT NULL CHECK (length(trim(correo)) BETWEEN 3 AND 254)
);
