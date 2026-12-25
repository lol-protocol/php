# El historial de tasas de cambio

Las reglas de `src/Repositories/Catalogos/HistorialDeTasasRepository.php`, con el porqué de cada una. Están acá y no en los comentarios del código
para que el archivo quede corto; cada método del código dice en una línea qué hace y apunta a este documento.

## Qué es la clase

El historial de las tasas de cambio (tabla `historial_de_tasas`, migración 018): una fila cada vez que cambia la tasa de una moneda, la fecha de
su cotización o su fuente. La llena un trigger sobre `monedas`, no este código: acá solo se lee.

Una tasa es cuántos dólares vale una unidad de la moneda (`monedas.tasa_a_usd`). Cuando `cotizada_en` es `NULL` la tasa es de ejemplo (la de la
migración 005): no se compara con una real, porque el «cambio» sería entre una cifra inventada y una verdadera.

## `DIAS_DEL_RESUMEN`

Con cuántos días de diferencia se compara la tasa actual en el resumen.

## `monedas()`

Las monedas de las que se puede pedir el historial, por código: «CLP - Peso chileno». El dólar no está: es la base de todas las tasas y vale
siempre 1.

## `resumen()`

Una fila por moneda con su tasa de hoy y la que tenía `DIAS_DEL_RESUMEN` días antes de la fecha de su última cotización (la más reciente que ya
existía ese día). `tasa_antes` es `null` si la tasa de hoy es de ejemplo o si el historial no llega tan atrás: el sistema lleva menos de ese
tiempo guardando las tasas, y lo que no se guardó no se puede recuperar. Una tasa de ejemplo (`cotizada_en NULL`), de hoy o de antes, nunca sale
en la comparación: `NULL` no es menor ni igual a nada.

Se mide hasta la fecha de la última cotización de cada moneda, no hasta hoy: una moneda cuya tasa lleva dos semanas sin actualizarse no muestra
un cambio de «30 días» que en realidad es de 44.

## `deLaMoneda()`

Una página del historial de una moneda, de la más reciente a la más antigua. `tasa_anterior` es la tasa de la fila que va justo antes, para
mostrar cuánto cambió: `null` en la primera fila del historial y siempre que una de las dos sea de ejemplo.

Se pagina con `LIMIT`/`OFFSET` porque es el historial de UNA moneda (una fila por día como mucho, unos cientos al año): el de todas juntas no se
pide nunca.

Devuelve una `Pagina`: las filas traen `id`, `tasa_a_usd`, `cotizada_en`, `fuente`, `registrada_en` y `tasa_anterior`.

## `exportarHistorial()`

TODAS las filas del historial de una moneda, las mismas y en el mismo orden que `deLaMoneda()` reparte en páginas, de a una y sin juntarlas en
memoria: es lo que baja el CSV, que no puede cortar en páginas.

## `consultaDelHistorial()`

La consulta del historial de una moneda, una sola para la pantalla y el CSV (ver `PagoRepository`).
