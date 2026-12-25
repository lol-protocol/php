# Reglas de negocio de un pago

Las reglas de `src/Dominio/ReglasDePago.php`, con el porqué de cada una. Están acá y no en los comentarios del código para que el archivo
quede corto; cada método del código dice en una línea qué hace y apunta a su sección.

## Qué es la clase

Las reglas de negocio de un pago, separadas de `PagosController`: que la boleta sea del cliente y esté vigente, que la fecha y el monto cuadren
con ella, que los campos sueltos estén bien. Son funciones puras (reciben la boleta ya leída y devuelven si cumple o el mensaje del primer
error), así que se prueban sin HTTP ni base y las comparten el alta y la edición. El controlador solo decide qué hacer con el resultado.

## `boletaEsValidaParaCliente()`

Una boleta solo es un origen válido para el pago de `$clienteId` si existe, es de ese mismo cliente y no está anulada (evita registrar un cobro
contra una boleta ajena o ya sin efecto).

## `fechaPagoEsValida()`

No se puede registrar un pago con fecha anterior a que la boleta fue emitida.

## `boletaAnuladaCongelaElPago()`

Un pago cuya boleta ya fue anulada queda congelado: al anularla se emitió una nota de crédito por lo que estaba cobrado en ese momento, y esa
nota no se recalcula. Si después se pudiera anular o editar el pago, la plata se contaría dos veces (el pago sale de la caja y la nota lo sigue
devolviendo) o la devolución quedaría corta. Es la regla simétrica de `boletaEsValidaParaCliente()`, que ya impide cargar un pago nuevo contra
una boleta anulada.

## `montoNoSuperaElSaldo()`

Un pago no puede pasarse del saldo, ni por la unidad menor de su moneda. Se compara en milésimas enteras (ver `Dinero`): el margen de un
centavo que tenía antes evitaba que el ruido de la coma flotante rechazara pagar justo el saldo, pero dejaba cobrar un centavo de más.

## `montoNoSuperaElSaldoAlEditar()`

Misma regla que `montoNoSuperaElSaldo()` pero al EDITAR un pago ya existente: `BoletaRepository::porId()` calcula el saldo restando todos los
pagos vigentes de la boleta, este mismo pago incluido, así que hay que sumarle de vuelta `$montoViejo` antes de comparar contra el monto nuevo
(si no, el pago se estaría descontando a sí mismo).

Dejar el monto como estaba (o bajarlo) nunca se rechaza, ni en una boleta que ya estaba sobrecobrada, con saldo negativo: sin eso un pago de
esa boleta no se podría editar ni para corregirle la fecha.

## `metodoEsValido()`

El método tiene que ser uno de los que ofrece el formulario: lo valida la app y lo restringe la base (migración 004).

## `errorDeLosCampos()`

El primer error en los campos sueltos de un pago, o `null` si están bien: los chequeos que comparten el alta y la edición, con los mismos
mensajes (antes escritos dos veces). Devuelve el mensaje y no un booleano porque el formulario lo muestra tal cual, igual que
`ValidacionDeTextos::primerTextoLargo()`.

`$moneda` es la del pago: en una moneda sin decimales (yen, won) el monto tiene que ser entero. Sin ella solo se chequea el rango.

Un pago es algo que ya ocurrió: con fecha futura entraría en los ingresos de un mes que no termina.

## `errorContraLaBoleta()`

El primer error de un pago contra su boleta, o `null`: la fecha no puede ser anterior a la emisión y el monto no puede pasarse del saldo. Al
editar se pasa `$montoViejo`, lo que el pago ya tenía, porque el saldo de la boleta ya lo descuenta (ver `montoNoSuperaElSaldoAlEditar()`); al
dar de alta, `null`.
