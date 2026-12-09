-- 024: anonimizar un cliente (migracion 022) tambien saca su NOMBRE de la auditoria de lo que se le cargo.
--
-- La 022 reescribia solo la entrada de auditoria del alta del cliente. Pero las entradas de sus boletas («Boleta #5 para Zoe: ...»), sus
-- pagos («Pago #7 de Zoe: ...») y la devolucion de sus notas de credito («... devueltos a Zoe el ...») tambien llevan el nombre, y seguian
-- guardandolo para siempre: anonimizar dejaba el nombre en la pantalla de Auditoria. Ahora AnonimizacionRepository::anonimizar reescribe
-- esas entradas (solo las de ESE cliente: se llega a ellas por el cliente de cada boleta, pago o nota, no buscando el nombre en todo el
-- texto, que tocaria a quien se llame parecido), y guarda aqui el detalle original de cada una para que deshacer las deje como estaban.
--
-- Como el resto de los originales (datos_anonimizados), esto es dato personal guardado hasta que vence el plazo para deshacer: la purga
-- (bin/purgar_anonimizados.php) lo borra en cascada junto con el cliente. Las anonimizaciones que ya se hicieron con la 022 no se
-- corrigen sola: hay que deshacerlas (si no vencio el plazo) y anonimizar de nuevo; las vencidas ya no tienen los originales y esas
-- entradas de auditoria conservan el nombre.
--
-- Idempotente: IF NOT EXISTS.

CREATE TABLE IF NOT EXISTS datos_anonimizados_auditoria (
    auditoria_id INTEGER PRIMARY KEY REFERENCES auditoria (id) ON DELETE CASCADE,
    cliente_id   INTEGER NOT NULL REFERENCES datos_anonimizados (cliente_id) ON DELETE CASCADE,
    detalle      TEXT NOT NULL
);

CREATE INDEX IF NOT EXISTS datos_anonimizados_auditoria_por_cliente ON datos_anonimizados_auditoria (cliente_id);
