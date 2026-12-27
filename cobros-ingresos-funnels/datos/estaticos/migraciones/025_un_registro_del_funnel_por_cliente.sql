-- 025: un solo registro del funnel por cliente.
--
-- «Ingresos por canal» suma lo cobrado a un cliente en cada registro del funnel que lo nombra: con dos registros del mismo cliente,
-- su cobro entraba dos veces en el total. La app no crea esos registros; una carga de datos externa si podia.
--
-- Si la base ya tiene duplicados, esta migracion falla y no cambia nada. Para verlos:
--     SELECT cliente_id, COUNT(*) FROM usuarios_funnel WHERE cliente_id IS NOT NULL GROUP BY cliente_id HAVING COUNT(*) > 1;
-- Cual registro queda (o cual deja de apuntar al cliente) lo decide una persona.
--
-- El indice idx_funnel_cliente (006) se conserva. Idempotente: IF NOT EXISTS.

CREATE UNIQUE INDEX IF NOT EXISTS usuarios_funnel_un_registro_por_cliente
	ON usuarios_funnel (cliente_id) WHERE cliente_id IS NOT NULL;
