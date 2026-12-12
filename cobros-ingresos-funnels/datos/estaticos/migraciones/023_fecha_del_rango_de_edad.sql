-- 023: cada rango de edad dice desde cuando es.
--
-- Desde la 021 la base guarda el tramo de edad, no la fecha de nacimiento, y el tramo NO envejece: quien tenia 24 y cumple 25 sigue en
-- «18-24». Sin la fecha no se puede recalcular (en «18-24» hay gente de 18 a 24 anios, y no se sabe cuando cambia de tramo), y guardar
-- algo mas fino (el anio de nacimiento) volveria a ser un dato personal. Lo que si se puede es decir de cuando es el tramo, para que
-- quien lo mira sepa cuanto puede haberse movido: rango_de_edad_al es la fecha en que se calculo.
--
--   * Una fila nueva: el dia del alta (ClienteRepository::crear lo pone, y el DEFAULT cubre un INSERT directo).
--   * Las filas que ya existian: la fecha en que se aplico la 021 (migraciones_aplicadas.aplicada_en), que es cuando se les calculo el
--     tramo. Si esa fila de control no esta (una base armada a mano), la de hoy.
--
-- Idempotente: IF NOT EXISTS y el relleno solo toca lo que esta en NULL.

ALTER TABLE clientes        ADD COLUMN IF NOT EXISTS rango_de_edad_al DATE;
ALTER TABLE usuarios_funnel ADD COLUMN IF NOT EXISTS rango_de_edad_al DATE;

UPDATE clientes SET rango_de_edad_al = COALESCE(
    (SELECT aplicada_en::date FROM migraciones_aplicadas WHERE version = '021_solo_el_rango_de_edad'), CURRENT_DATE)
WHERE rango_de_edad_al IS NULL;
UPDATE usuarios_funnel SET rango_de_edad_al = COALESCE(
    (SELECT aplicada_en::date FROM migraciones_aplicadas WHERE version = '021_solo_el_rango_de_edad'), CURRENT_DATE)
WHERE rango_de_edad_al IS NULL;

ALTER TABLE clientes        ALTER COLUMN rango_de_edad_al SET DEFAULT CURRENT_DATE;
ALTER TABLE clientes        ALTER COLUMN rango_de_edad_al SET NOT NULL;
ALTER TABLE usuarios_funnel ALTER COLUMN rango_de_edad_al SET DEFAULT CURRENT_DATE;
ALTER TABLE usuarios_funnel ALTER COLUMN rango_de_edad_al SET NOT NULL;
