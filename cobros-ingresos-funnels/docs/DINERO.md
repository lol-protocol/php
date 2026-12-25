# Cómo se manejan los montos

Las reglas de `src/Dominio/Dinero.php`, con el porqué de cada una. Están acá y no en los comentarios del código para que el archivo quede corto;
cada método del código dice en una línea qué hace y apunta a su sección.

## Qué es la clase

Montos de dinero sin el ruido de la coma flotante. La base los guarda `NUMERIC(15, 3)`, exactos (migración 019); en PHP viajan como `float`, y
sumar o restar floats arrastra error (`0.1 + 0.2` da `0.30000000000000004`). Para compararlos se pasan a milésimas enteras (`milesimas()`):
ahí la suma y la resta de montos de hasta tres decimales es exacta.

## `UN_CENTAVO`

Un centavo: la regla deliberada de que **un centavo o menos cuenta como cero** (el monto mínimo de cada moneda es su unidad menor, ver
`ValidacionDeMontos::montoEnRango()`): un residuo de redondeo no deja una boleta pendiente para siempre. Una sola constante para el PHP
(`cuentaComoCero()`), el SQL (`BoletaRepository::ESTADO_SQL` y la cartera por antigüedad) y los campos de monto de los formularios.

## `cuentaComoCero()`

`true` si el monto es de un centavo o menos (un saldo en cero o negativo también). Se compara en milésimas enteras, como el resto de la clase.

## `deTexto()`

El monto de un texto de formulario: solo dígitos con punto decimal opcional (`"1500.50"`, `"100"`). Un formulario del navegador siempre lo
manda así (`type="number"`, `step 0.01`); un script puede mandar `"1.500,50"`, y `(float)` lo lee como 1.5 sin avisar, porque corta en la primera
coma: una boleta 1.000 veces menor. Por eso no se acepta nada que no sea exactamente un monto: ni coma decimal, ni separador de miles, ni signo,
ni exponente.

Tres decimales justos tampoco: `"1.500"` tiene la forma de un grupo de miles, y quien usa el punto de miles escribe así el mil quinientos;
leído como 1.5 es el mismo error de mil veces que la coma decimal. Se rechaza en vez de adivinar. Con uno o dos decimales, o con cuatro o más,
no hay ambigüedad y se lee (quien llama redondea al centavo: ver `Peticion::monto()`).

En una moneda de tres decimales (dinar kuwaití, rial omaní…) tres decimales son lo normal y no se confunden con un punto de miles; en las demás,
tres justos se rechazan.

Lanza `InvalidArgumentException` si el texto no es un monto.

## `milesimas()`

El monto en milésimas enteras: `602.85` → `602850`, `1.505` → `1505`. Es lo que usan las reglas de dinero desde la migración 019 (montos de hasta
tres decimales): una moneda de dos decimales solo tiene ceros en la tercera, así que comparar en milésimas da lo mismo que comparar en centavos
para ella, y para el dinar kuwaití no pierde el fils. Redondea a la milésima más cercana, como `centavos()` al centavo.

Lanza `InvalidArgumentException` si el monto es `INF` o `NAN`.

## `paraLaBase()`

El monto como texto para guardarlo, con sus tres decimales: `999999999999.999` → `"999999999999.999"`. Un float pasado tal cual a PDO se escribe
con 14 cifras: ese mismo monto llegaba como `"1.0E+12"` y desbordaba la columna (un 500), y `123456789012.345` se guardaba como
`123456789012.35`.

## `centavos()` (en desuso)

El monto en centavos enteros: `602.85` → `60285`. Redondea al centavo más cercano (no trunca: `0.57 * 100` da `56.99999999999999`), así que también
absorbe el ruido de una suma o resta de floats. Acepta el texto que devuelve la base (`'602.85'`).

Un monto que no es finito es un error de quien llama: convertirlo a 0 lo dejaría pasar cualquier comparación.

Desde la migración 019 los montos llevan hasta tres decimales y `centavos()` pierde el tercero: usar `milesimas()`. Se deja, sin usos en `src/`,
porque sus pruebas documentan la regla vieja.
