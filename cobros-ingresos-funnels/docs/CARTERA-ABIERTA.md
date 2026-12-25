# La cartera abierta

Las reglas de `src/Repositories/Cartera/CarteraAbierta.php`, con el porqué de cada una. Están acá y no en los comentarios del código para que el
archivo quede corto; cada método del código dice en una línea qué hace y apunta a su sección.

## Qué es la clase

La cartera abierta: lo que falta cobrar de las boletas vigentes, a la tasa de hoy. Su consulta (`saldosAbiertosSql()`) es la única definición de
«cartera»: la suman por tramo de antigüedad el Dashboard y Cobros, y por cliente `CobranzaRepository`. Separada de `IngresosYCobrosRepository`,
que valúa todo a la tasa que cada fila guardó al crearse.

## `TRAMOS`

Los tramos de antigüedad de la cartera: etiqueta → último día de vencida que incluye (`null` = sin tope). Es la única lista: `tramoDeAntiguedad()`
la recorre y `carteraPorAntiguedad()` arma de ella el `CASE` de SQL, así que las dos formas de clasificar una boleta no pueden discrepar.

## `saldosAbiertosSql()`

La consulta de las boletas con saldo abierto, una fila cada una: `boleta_id`, `cliente_id`, `fecha_vencimiento`, `dias_vencido` (hoy menos el
vencimiento: cero o menos es que todavía no vence) y `saldo_usd` (lo que falta cobrar, a la tasa de hoy). Excluye las anuladas y las que deben
un centavo o menos, medido en la moneda de la boleta (como `BoletaRepository::ESTADO_SQL` y `EstadoBoleta`): una boleta «pagada» en el listado
no es deuda aquí, y una «vencida» sí lo es, valga lo que valga su moneda en dólares.

Es la única definición de «cartera»: la suman por tramo `carteraPorAntiguedad()` (el Dashboard y Cobros) y por cliente `CobranzaRepository`, así
que el total de una y de otra no pueden discrepar. Se usa como tabla derivada: `"FROM (" . saldosAbiertosSql() . ") s"`.

## `carteraPorAntiguedad()`

Saldo pendiente de la cartera (sin boletas anuladas), agrupado por antigüedad de vencimiento. Es lo que se debe hoy, así que se valúa en USD a la
tasa de hoy (`monedas.tasa_a_usd`) y no a la que tenía cada boleta al emitirse: es el único total en USD que se mueve con la tasa.

Se suma en SQL y responde 4 filas. Antes traía las 117 mil boletas de una base mediana a PHP y las recorría en un `foreach`: 668 ms, 58 MB y
crecía en línea recta con las boletas. Lo pagado se agrega una sola vez por boleta (un hash join) y no con una subconsulta por fila como hace la
vista `boletas_con_saldo`, que es lo que conviene para pocas boletas pero no para todas. Un saldo de un centavo o menos no es cartera (puede ser
un redondeo).

Devuelve `array<string, float>`: etiqueta del tramo → saldo en USD, en el orden de `TRAMOS`.

## `tramoDeAntiguedad()`

Una boleta que vence hoy todavía está al día: es la misma regla que `EstadoBoleta` (vencida recién cuando el vencimiento < hoy). Con «< 0» se la
contaba como vencida en la cartera mientras el listado la mostraba pendiente.

## `tramoSql()`

El `CASE` de SQL que da el índice del tramo (0, 1, 2…) de una cantidad de días vencida, armado de `TRAMOS`. `$dias` es siempre una expresión fija
del código, nunca entrada de usuario.
