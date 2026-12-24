# Cómo se conecta la app a la base

Las decisiones de `src/Nucleo/Database.php`, con el porqué de cada una. Están acá y no en los comentarios del código para que el archivo
quede corto; cada método del código dice en una línea qué hace y apunta a este documento.

## `connection()`

La conexión compartida del request (o del proceso de CLI).

## `debeSerPersistente()`

En la web (PHP-FPM, `php -S`) la conexión se reutiliza entre peticiones: abrirla cuesta entre 10 y 20 ms con una base local (más con una
remota), más que todo lo demás que hace una pantalla liviana (Auditoría pasa de 14 a 3 ms). En CLI —migraciones, seed y tests— nunca: ahí cada
conexión tiene que ser propia. `DB_PERSISTENT=0` la apaga, por ejemplo detrás de un pooler como PgBouncer, o si hay más procesos de PHP que
`max_connections` en Postgres (cada uno guarda su conexión abierta).

## `conectar()`

Una conexión nueva, independiente de la compartida. La usa `connection()` la primera vez, y los tests que necesitan hacer de segundo proceso
(dos anulaciones simultáneas, dos envíos del mismo formulario): por eso, sin pedirlo, no es persistente (una persistente devolvería la misma que
ya tienen).

### Conexión persistente y reintento

Con `$persistente` la conexión queda en el proceso y la siguiente petición la reutiliza. Lo que se podía temer —que una petición que murió a
mitad de una transacción le deje su estado a la siguiente— no pasa: PDO deshace sola la transacción pendiente cuando se la suelta. Lo que sí
pasa es que la conexión guardada puede estar muerta (se reinició Postgres, o cortó las inactivas): el primer comando falla con «SSL connection
has been closed unexpectedly», que sin reintento era un 500 para la primera petición de cada proceso. Por eso se reintenta una vez, ya con una
conexión nueva (`DatabasePersistenteTest`).

Cuando la conexión guardada estaba muerta, PDO la descarta al fallar y el segundo intento abre una nueva. Si la base de verdad no está, ese
también falla y el error sube igual.

### Zona horaria

También fija la zona horaria, la de PHP y la de la sesión de Postgres a la vez y desde el mismo valor: es el único punto por el que pasan la
web, el seed, las migraciones y los tests de integración. Antes no la fijaba nadie y cada reloj usaba la suya: `EstadoBoleta` decide «vencida»
con `date()` de PHP y el gráfico de antigüedad con `CURRENT_DATE` de Postgres, así que si `php.ini` y el servidor de base diferían, la misma
boleta figuraba vencida en un lado y al día en el otro durante algunas horas por día.

## `transaccion()`

Corre `$operacion` dentro de una transacción de la conexión compartida y devuelve lo que ella devuelva: o quedan todas sus escrituras o
ninguna. Si ya hay una abierta, se anida con un `SAVEPOINT`. Los detalles, en `Transaccion::correr()`.

## `esValorRepetido()`

`true` si `$e` es un valor repetido en una columna única. Se mira el código (SQLSTATE `23505`) y no el texto, que cambia con el idioma del
servidor (`lc_messages`).
