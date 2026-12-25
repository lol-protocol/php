# El listado de boletas de Cobros

Las reglas de `src/Repositories/Boletas/ListadoDeBoletas.php`, con el porqué de cada una. Están acá y no en los comentarios del código para que el
archivo quede corto; cada método del código dice en una línea qué hace y apunta a este documento.

## Qué es la clase

El listado de la pantalla de Cobros (y su exportación a CSV): las boletas de un rango de emisión, con sus filtros de estado y de cliente.

## `ESTADO_SQL`

La regla de `EstadoBoleta::calcular()` escrita en SQL, para filtrar y paginar por estado en la base (ver `pagina()`). Es la misma regla dos
veces, así que `EstadoBoletaSqlTest` las compara con todos los bordes: quien cambie una tiene que cambiar la otra o ese test falla. Se aplica
sobre `boletas_con_saldo`, que es de donde sale `b.pagado`.

## `pagina()`

Listado paginado para la pantalla de Cobros. Incluye anuladas (con su badge) salvo que se filtre explícitamente por otro estado.

El estado (pagada/parcial/pendiente/vencida/anulada) no se guarda en la base: el que muestra cada fila lo calcula `EstadoBoleta` a partir de los
pagos aplicados. Para filtrar por estado y paginar sin traer todo el rango a PHP, la misma regla está escrita en SQL (`ESTADO_SQL`). Antes ese
camino leía todas las boletas del rango, las filtraba en un array y recién ahí cortaba la página: con 120 mil boletas el límite de memoria de PHP
no alcanzaba y la pantalla salía en blanco con un 500 (lo vigila `RendimientoAEscalaTest`).

## `exportar()`

TODAS las boletas que `pagina()` mostraría con esos filtros (todas las páginas), de a una y en el mismo orden, para exportarlas: ver
`Paginacion::recorrer()`.

## `consultaDelListado()`

La consulta del listado de Cobros, armada una sola vez para que la página que se ve y lo que se exporta no puedan discrepar en filtros ni en
orden.

Sin filtro de estado el conteo no necesita los pagos (ni la vista que los suma por boleta). El desempate por `id` da un orden total: sin él, dos
boletas del mismo día podían cambiar de lugar entre la página 1 y la 2.
