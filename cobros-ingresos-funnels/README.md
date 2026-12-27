# Panel de Cobros, Ingresos y Funnel

Pequeño sistema en PHP (sin framework) para analizar:

- **Ingresos** devengados (boletas emitidas al usuario) vs. **cobros** reales (caja).
  Solo se registran pagos que el usuario nos hace a nosotros — no hay módulo de
  costos ni pagos propios del negocio.
- **Cartera** pendiente, con antigüedad de saldo (al día / 1-30 / 31-60 / 61+ días).
- **Cobranza** (`?page=cobranza`): la misma cartera, cliente por cliente: quién debe, cuánto
  (saldo total y saldo ya vencido, en USD a la tasa de hoy), cuántas boletas y desde cuándo (los
  días de la boleta que lleva más tiempo vencida), con su email para reclamar y un acceso directo a
  registrar su pago. Se ve por defecto a los que tienen saldo vencido, o todo el saldo abierto, y se
  ordena por monto vencido, antigüedad, saldo o nombre. Sus totales son los del Dashboard: las dos
  pantallas salen de la misma consulta (`CarteraAbierta::saldosAbiertosSql()`).
- **Flujo de caja esperado** (`?page=flujo`): lo que falta cobrar, repartido por el mes en que se
  espera cobrarlo, en USD a la tasa de hoy: lo ya vencido aparte, un mes por cada uno de los
  próximos 3, 6 (por defecto) o 12, y «Más adelante». La suma de las filas es exactamente la cartera
  pendiente del Dashboard (sale de la misma consulta). **Cuándo se espera cada cobro** lo elige el
  selector «Cobro esperado» (`?supuesto=`): con **el atraso habitual de cada cliente** (por defecto)
  cada boleta por vencer se corre según cuánto suele atrasarse ese cliente; con **el día del
  vencimiento** se supone que todos pagan a tiempo. Es una estimación, no una promesa de pago, y lo
  vencido no se reparte en ninguno de los dos (ver «Atraso habitual» en las notas de diseño).
- **Tasas de cambio** (`?page=tasas`): una fila por moneda con su tasa de hoy (cuántos dólares vale una
  unidad y cuántas unidades vale un dólar), la fecha de su cotización y cuánto cambió en 30 días; con
  `?moneda=CLP`, el historial de esa moneda, paginado, con el cambio de cada fila frente a la anterior.
  Solo lee: las tasas las carga `bin/actualizar_tasas.php` y el historial lo anota la base (ver
  «Historial de las tasas»). Se exporta a CSV (ver «Exportar a CSV»).
- **Pagos**: por mes y por método (transferencia, tarjeta, efectivo).
- **Funnel de conversión**: visitante → registrado → lead → cliente, con tasas por
  etapa, por canal de adquisición y por país/género/rango de edad. Y lo que **vale cada
  canal**: de los usuarios que visitaron en el período, lo que ya cobraron los que se volvieron
  clientes (pagos menos notas de crédito, en USD, hasta hoy), su LTV por cliente y lo que vale
  cada visita («Por visitante»). Ver «Ingresos por canal» en las notas de diseño.
- **Cohortes**: qué % de cada cohorte (mes de primera visita) convirtió a cliente
  dentro de 0, 1, 2 o 3 meses.
- **Segmentación de clientes**: top país, ciudad, idioma, género y rango de edad por facturación. La ciudad
  se escribe a mano, así que se agrupa por país y por su clave sin mayúsculas, tildes ni espacios de más
  («Bogotá» y «bogota » son una sola; «Santiago» de Chile y de República Dominicana, dos).
- **LTV (valor de vida)** promedio por cliente, agrupado por cohorte de alta —
  histórico y sin filtrar por período, para no distorsionar la comparación entre
  cohortes viejas y nuevas.
- **Comparativo automático** de los KPIs del dashboard contra el período anterior
  y contra el mismo período del año pasado.
- **Rango de fechas personalizado**: además del selector de últimos 3/6/12 meses,
  se puede fijar un Desde/Hasta exacto en Dashboard, Cobros, Pagos, Funnel y Cohortes.
- **Multi-moneda**: cada cliente factura y paga en la moneda de su país (catálogo
  de ~240 países/territorios); los totales y gráficos agregados se consolidan a USD.
- **Clientes**: alta manual, buscador y ficha con su historial completo (boletas,
  pagos y su recorrido por el funnel si entró por ahí). Desde la ficha se carga una
  boleta o un pago con el cliente ya elegido. Los desplegables de "Nueva boleta" y
  "Nuevo pago" muestran los primeros 500 clientes por nombre y avisan si hay más.
  El alta valida país, email, fecha de nacimiento (que **no se guarda**: queda solo el rango de edad) y el largo de cada texto; el
  idioma es libre, pero se guarda normalizado ("INGLES" → "Ingles") y el
  formulario sugiere los que ya tienen clientes, para que el dashboard no los
  parta en filas distintas.
- **Boletas y pagos**: alta, edición y anulación. Anular es un soft-delete (queda
  marcada "Anulada" y se excluye de los agregados) para no perder el rastro. Un
  doble clic en "Guardar" no crea un segundo pago ni una segunda boleta.
- **Notas de crédito (devoluciones)**: anular una boleta que ya tenía pagos emite una
  nota por lo cobrado. La pantalla «Notas de crédito» (`?page=notas`) lista las que
  siguen pendientes de devolver, las ya devueltas o todas, y desde ahí se anota el día
  en que se le devolvió la plata al cliente (queda en la auditoría). El Dashboard
  muestra cuánto falta devolver y la ficha del cliente, el estado de cada nota.
- **Auditoría**: historial de cada alta, edición y anulación de boletas, pagos y
  clientes, con fecha y el detalle de qué cambió, de la más reciente a la más
  antigua (se navega con «Más antiguas» y «Más recientes»). Sin login (ver más
  abajo), el usuario de toda entrada nueva es "Sistema"; las de antes de sacarlo
  conservan el suyo.
- **Paginación** en los listados grandes (boletas, pagos, clientes).
- **Exportar a CSV** las listas de trabajo: Cobros e ingresos (`?page=cobros-csv`),
  Pagos (`?page=pagos-csv`), Cobranza (`?page=cobranza-csv`) y Notas de crédito (`?page=notas-csv`). Cada una tiene su enlace
  «Exportar CSV» y baja **todas** las filas que la pantalla mostraría con sus filtros
  actuales (período, estado, cliente, alcance, orden), no solo la página que se ve. Es un
  CSV estándar (UTF-8 con marca de orden para que Excel muestre bien las tildes, comas,
  decimales con punto, fechas `AAAA-MM-DD`; los montos de boletas y pagos llevan los decimales
  de su moneda, como la pantalla: `1500` en yenes, `1500.00` en dólares). Un texto que empiece con `=`, `+`, `-` o `@`
  lleva un apóstrofe delante, para que Excel o LibreOffice no lo ejecuten como fórmula (un
  cliente llamado `=HYPERLINK(...)`); los números no se tocan. Se exporta de a mil filas,
  así que una base grande no agota la memoria de PHP. Llevan datos personales (nombre y
  email de los clientes): valen las mismas precauciones de acceso que el resto de la app
  (ver «Antes de exponerlo»), y se mandan con `Cache-Control: no-store`.
  El **Funnel** exporta sus **ingresos por canal** (`?page=funnel-csv`: una fila por canal y «Todos los canales» al
  final, con el período elegido; el LTV y lo cobrado por visitante quedan vacíos si no hay con quién calcularlos) y las
  **Cohortes** su conversión acumulada (`?page=cohortes-csv`: conteos, no porcentajes, con el mes en ISO y cuántos meses
  lleva cerrada cada cohorte). Los encabezados no empiezan con `+` ni con `=`: `EscritorCsv` le antepone un apóstrofe a lo
  que parece una fórmula. **Clientes no se exporta a propósito**: sería sacar nombre y email de todos los clientes del panel.
  El **Flujo de caja** también se exporta (`?page=flujo-csv`): las filas de la pantalla con el
  horizonte y el supuesto elegidos (el cobro esperado como «Ya vencido», «Más adelante» o el mes
  `AAAA-MM`, y el saldo como número en dólares). No lleva fila de totales: los clientes de una fila se repiten en
  otra y no se pueden sumar. Las **Tasas de cambio** también (`?page=tasas-csv`): sin moneda, el
  resumen de todas; con `?moneda=CLP`, **todo** el historial de esa moneda, no solo la página que
  se ve. Las tasas van como números con sus decimales (ocho el valor en dólares, seis las unidades
  por dólar) y una tasa de ejemplo como «de ejemplo», igual que en la pantalla.

> El panel no tiene login: es de acceso libre, sin cuentas de usuario. Había una
> pantalla de login con sesión, bloqueo por fuerza bruta y gestión de usuarios del
> sistema (alta, cambio de contraseña, revocar acceso); se sacó de la app y quedó
> en `_Garbage/` (código completo, no se borró) por si hace falta reactivarla —
> ver `_Garbage/README.md` para el detalle de qué se movió y qué se tocó en el
> resto de la app para poder sacarla. Para publicarlo en internet, leé antes el
> aviso de acceso en "Despliegue en producción".

## Requisitos

- PHP >= 8.3 con `pdo_pgsql`, `mbstring` y `ctype` (la CI corre en 8.3, el mínimo, y en 8.4 y 8.5; PHP 8.2
  deja de recibir parches de seguridad el 31 de diciembre de 2026)
- PostgreSQL (cualquier versión reciente); para los respaldos, también su cliente (`pg_dump` y `pg_restore`)
- Composer

## Instalación

```bash
composer install

# Base de datos: por defecto apunta a localhost:5432 / cobros_ingresos_funnels /
# usuario cobros_app. Si tu Postgres es distinto, exportá estas variables antes
# de seedear y de levantar el servidor (o poné las tuyas). La clave
# `cobros_app_dev` es solo de desarrollo local; en producción no se usa.
export DB_HOST=127.0.0.1 DB_PORT=5432 DB_NAME=cobros_ingresos_funnels \
       DB_USER=cobros_app DB_PASSWORD=cobros_app_dev

# Desarrollo: permite correr el seed y completa con valores por defecto las
# DB_* que falten. Sin APP_ENV=dev (o sea, en produccion) las credenciales son
# obligatorias y la app no arranca si falta alguna.
export APP_ENV=dev

# Crear el rol y la base si todavia no existen:
psql -h $DB_HOST -U postgres -c "CREATE ROLE $DB_USER LOGIN PASSWORD '$DB_PASSWORD';"
psql -h $DB_HOST -U postgres -c "CREATE DATABASE $DB_NAME OWNER $DB_USER;"

php bin/recrear_con_datos_de_ejemplo.php      # arma el esquema con las migraciones y carga datos de ejemplo
php -S localhost:8000 -t public   # solo para desarrollo, ver "Despliegue en producción"
```

Abrí `http://localhost:8000` — te va a mostrar el Dashboard directo, sin login.

Volver a correr `php bin/recrear_con_datos_de_ejemplo.php` en cualquier momento borra la base, la
reconstruye con las migraciones de `datos/estaticos/migraciones/` y regenera los datos de
ejemplo desde cero (es reproducible: usa una semilla fija, así que el mismo día da
siempre los mismos datos; las fechas son relativas a hoy). Por eso solo corre con
`APP_ENV=dev`. Las mismas variables tienen que estar exportadas cuando corrés el
servidor, el seed y los tests, para que los tres apunten a la misma base.

## Despliegue en producción

> **Primer despliegue paso a paso:** [`docs/DESPLIEGUE.md`](docs/DESPLIEGUE.md) (en orden, con la comprobación de cada paso).
> Lo que sigue explica cada pieza.

`php -S` (el comando de arriba) es el servidor de desarrollo embebido de PHP.
El propio manual de PHP dice que no está pensado para producción (es
mono-proceso, sin tuning de rendimiento ni manejo serio de concurrencia). Para
correr esto de verdad hace falta **PHP-FPM + un servidor web** (nginx, Caddy o
Apache) delante.

> **Antes de exponerlo: el panel no tiene login.** Quien llegue a la URL puede ver
> todos los datos —incluidos el email, la ciudad y la edad de cada cliente— y crear,
> editar y anular boletas, pagos y clientes. Ponelo detrás de algún control de acceso
> que resuelva el servidor web o la red: autenticación básica en nginx (en el
> ejemplo de abajo), una lista de IPs permitidas o una VPN. Por qué no tiene login y
> cómo reactivarlo: `_Garbage/README.md`.

Ejemplo mínimo con nginx (con el socket de PHP-FPM que trae Ubuntu 24.04; en 26.04 es `php8.5-fpm.sock`; si el tuyo escucha en un puerto, `fastcgi_pass 127.0.0.1:9000;`):

```nginx
server {
    listen 443 ssl;
    server_name tu-dominio.com;
    root /ruta/al/proyecto/public;
    index index.php;

    # TLS: certificado real (ej. Let's Encrypt/certbot) va acá.

    # Control de acceso: la app no tiene login propio, así que sin esto cualquiera
    # con la URL lee y modifica todo. Autenticación básica como mínimo (el archivo
    # se crea con `htpasswd -c /etc/nginx/.htpasswd usuario`, de apache2-utils).
    auth_basic "Panel de cobros";
    auth_basic_user_file /etc/nginx/.htpasswd;

    location / {
        try_files $uri /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;   # el valor de `listen` en el pool (www.conf)
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        # Las variables DB_* tienen que llegar al proceso de PHP-FPM, no alcanza
        # con exportarlas en la shell: se configuran en el pool de php-fpm
        # (www.conf: env[DB_HOST] = ..., etc.) o vía fastcgi_param acá mismo.
    }
}
server {
    listen 80;
    server_name tu-dominio.com;
    return 301 https://$host$request_uri;   # nginx redirige a HTTPS, no la app
}
```

En vez de la contraseña (o además), se puede limitar por red: dentro del `server`,
`allow 203.0.113.10; allow 10.8.0.0/24; deny all;` deja entrar solo a esas direcciones
(la oficina, la VPN). Cualquiera de las dos cosas tiene que estar puesta **en todo el
`server`**, no solo en `location /`: así cubre también `/assets/` y cualquier ruta nueva.

**Comprobar que quedó bien puesto**, desde afuera y sin credenciales:

```bash
php bin/comprobar_acceso.php https://tu-dominio.com     # o: composer acceso -- https://tu-dominio.com
```

Pide siete pantallas con datos sin mandar ninguna credencial. Termina con `0` y dice
`PROTEGIDO` si todas contestan 401 o 403; con `1` y `ABIERTO` si alguna contesta (hay
que corregir el servidor antes de usar el panel con datos reales); con `2` si no puede
afirmar nada (una redirección —probá con la dirección a la que redirige, casi siempre
la https—, un 404, un 500, o que no pueda conectar). Si el acceso se limita por IP, hay
que correrlo desde una dirección que **no** esté permitida: desde una permitida el
panel contesta y parece abierto. Conviene repetirlo después de cada cambio en la
configuración del servidor web. No necesita la base de datos.

Con TLS terminado en este nginx no hay que agregar nada: el `fastcgi_params` de Ubuntu ya
pasa `HTTPS`. Si el TLS termina antes (un balanceador, un CDN), ese proxy tiene que mandar
`X-Forwarded-Proto: https`. De eso depende que la cookie de sesión salga con `Secure`
y que se mande `Strict-Transport-Security` (ver `App\Nucleo\ConexionSegura::esHttps()`).

### Configuración

Todo se lee de variables de entorno (con PHP-FPM, `env[...]` en el pool):

| Variable | Obligatoria | Para qué |
|---|---|---|
| `DB_NAME`, `DB_USER`, `DB_PASSWORD` | sí | La conexión a Postgres. Si falta alguna, la app no arranca y el log de errores nombra todas las que faltan. Pueden salir de `DATABASE_URL` (abajo). |
| `DATABASE_URL` | no | `postgresql://usuario:clave@host:puerto/base`: la forma en que `vps-setup/` entrega la base. Rellena `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASSWORD` que no estén definidas aparte. La clave puede ir con `%40`, `%3A`… (se decodifica). De los parámetros tras `?` solo se usa `sslmode` (también suelto, como `DB_SSLMODE`); para `verify-full` el certificado raíz va en `PGSSLROOTCERT`. |
| `APP_ENV_FILE` | no | La ruta de un archivo `.env` (ver «El archivo `.env`»). Si no se define, se busca `.env` en la carpeta del proyecto y en la de arriba. |
| `DB_HOST`, `DB_PORT` | no (`127.0.0.1`, `5432`) | |
| `DB_SSLMODE` | no | `sslmode` de libpq (`require`, `verify-full`…); también sale de `?sslmode=` en `DATABASE_URL`. Sin definir, vale `PGSSLMODE` o el `prefer` de libpq. |
| `DB_PERSISTENT` | no (`1` en la web) | Si la conexión a Postgres se reutiliza entre peticiones (ahorra entre 10 y 20 ms por petición; en CLI nunca es persistente). Poné `0` detrás de un pooler como PgBouncer, o si hay más procesos de PHP-FPM que `max_connections` en Postgres: cada proceso guarda su conexión abierta, así que `pm.max_children` no debería superarlo. |
| `APP_TIMEZONE` | no (`UTC`) | La zona horaria del negocio, en formato IANA (ej. `America/Argentina/Buenos_Aires`). Define qué día es "hoy" para vencimientos, rangos de fechas y notas de crédito, y se aplica a PHP y a Postgres por igual. |
| `TASAS_URL` | no (`https://open.er-api.com/v6/latest/USD`) | Solo para `bin/actualizar_tasas.php`: de dónde baja las tasas de cambio (tiene que ser https). Ver «Tasas de cambio». |
| `TASAS_FUENTE` | no (el host de `TASAS_URL`) | Solo para ese comando: cómo se llama la fuente en las pantallas y en la auditoría. |
| `RESPALDOS_CARPETA` | no (`datos/dinamicos/respaldos/`) | Dónde dejan y buscan los respaldos `bin/respaldar.php` y `bin/estado.php`. |
| `APP_ENV` | no | Solo `dev`, en desarrollo. En producción no se define. **Nunca se lee del `.env`.** |

**El archivo `.env`.** Si no hay variables de entorno (por ejemplo, porque el servidor las entrega en un archivo como hace `vps-setup/06_A`, con
`DATABASE_URL`), la app lee un `.env` de la carpeta del proyecto o, si el proyecto vive en una subcarpeta del repositorio, de la de arriba (o el que diga
`APP_ENV_FILE`). Reglas, pensadas para que el archivo no pueda hacer daño:

- **Lo que está definido de verdad en el entorno siempre gana** al archivo, y una `DB_*` suelta gana a la `DATABASE_URL`.
- **Solo se leen estos nombres**: `DATABASE_URL`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_SSLMODE`, `DB_PERSISTENT`, `APP_TIMEZONE`, `TASAS_URL`,
  `TASAS_FUENTE` y `RESPALDOS_CARPETA`. Un `APP_ENV=dev` escrito en el archivo se ignora: no puede convertir producción en desarrollo.
- Hay una plantilla: [`.env.ejemplo`](.env.ejemplo) (cópiala a `.env` y cambia los `<<COMPLETAR_...>>`).
- Formato mínimo: `NOMBRE=valor` por línea, `#` para comentarios, comillas opcionales; sin interpolación ni ejecución de nada.
- Una `DATABASE_URL` mal armada da un error que **no repite el valor** (lleva la clave). Un `.env` que existe pero no se puede leer (un permiso) también
  da un error que dice cuál es, en vez de caer en «faltan variables».
- El archivo debe ser **modo 600** y del usuario con el que corre PHP. Los comandos de `bin/` y los crons tienen que correr con **ese mismo usuario**
  para poder leerlo.

### Tasas de cambio

Los totales en USD de Dashboard, Cobros, Pagos, Cohortes, Cobranza, Flujo de caja, Tasas de
cambio y Funnel (sus ingresos por canal) convierten cada monto con una tasa de
`monedas.tasa_a_usd` (cuál, en «La tasa de cada día», más abajo). La migración `005` las
carga con valores de ejemplo, y mientras sigan así esas pantallas lo avisan arriba. Para
cargar las reales:

```bash
php bin/actualizar_tasas.php             # baja las tasas y las guarda
php bin/actualizar_tasas.php --simular   # dice qué cambiaría, sin guardar nada
```

**Primera puesta en marcha, en el servidor:**

1. `php bin/migrar.php`. Si la base ya tiene clientes, hacé antes un respaldo: la migración `021` borra las
   fechas de nacimiento (ver «Esquema de la base»).
2. `php bin/actualizar_tasas.php --simular`. Lee lo que traería la fuente y no guarda
   nada: dice cuántas monedas actualizaría, las que la fuente no trae, las que rechaza y,
   en la primera carga, cuántas boletas, pagos y notas de crédito pasarían de la tasa de
   ejemplo a la real (por moneda).
3. Si eso es razonable, la misma orden sin `--simular`, y después abrí el Dashboard: el
   aviso de tasas de ejemplo tiene que haber desaparecido (queda la fecha y la fuente).
4. Agregá el cron (más abajo). Si algo falla, el comando termina con error sin escribir
   nada, y el mensaje dice qué (la dirección que muestra es solo el servidor, nunca la
   clave).

Si el servidor no tiene salida a internet, o la fuente no es la de siempre,
`--archivo=tasas.json` lee el mismo formato de un archivo. La descarga usa el
`allow_url_fopen` de PHP (viene activado por defecto) y la verificación de certificados
del sistema; si falla por eso, el mensaje lo dice.

Baja las tasas de `TASAS_URL` (por defecto `https://open.er-api.com/v6/latest/USD`, de
ExchangeRate-API: gratis, sin clave, unas 160 monedas, una actualización por día;
revisá sus condiciones de uso, que piden nombrar la fuente: la app la nombra en cada
pantalla), valida lo que llegó y lo guarda en una transacción, con una entrada en la
auditoría. Está pensado para cron, una vez por día:

```
15 6 * * *  cd /ruta/al/proyecto && php bin/actualizar_tasas.php >/dev/null
```

(`>/dev/null` deja pasar solo la salida de errores, que es la que cron manda por mail:
un error, o una tasa que pide atención.) También está como `composer tasas`.

Como de estas tasas dependen todos los totales, escribe solo lo que se puede creer:

- La fuente tiene que traer al menos la mitad de las monedas del catálogo y datos de
  menos de 7 días; si no, no escribe nada y termina con error.
- Una tasa con un valor imposible (cero, texto, o fuera de lo que entra en la base) se
  deja como estaba y se informa.
- Una tasa ya real que salta más de 50% de una corrida a otra se deja como estaba y se
  informa (puede ser una devaluación de verdad o un error de la fuente): `--forzar` la
  acepta. La primera carga, sobre las de ejemplo, acepta cualquier diferencia.
- Una moneda que la fuente no trae queda como estaba, con la fecha que tenía.
- Una moneda que otra reemplazó (`monedas.reemplazada_por`, migración `016`: el `ZWL` por el
  `ZWG`, el `BGN` por el euro) no se toma de la fuente: vale su equivalencia fija con el
  reemplazo (`unidades_por_reemplazo`: 1,95583 BGN por euro, 2.498,7242 ZWL por ZWG, la cifra del manual operativo del banco central de Zimbabue de abril de 2024, que citan los avisos de la Bolsa de Valores de Zimbabue y la prensa; no pude abrir el texto original del banco), que se
  deriva en la misma corrida y pasa por las mismas reglas que las demás (el salto máximo, la
  primera carga que reexpresa lo grabado con la de ejemplo). Lo que la fuente diga de ella
  se descarta. Si la fuente no trae el reemplazo, queda sin dato como cualquier otra.
- Las pantallas avisan cuando una moneda con boletas o pagos tiene una tasa de ejemplo
  o de hace más de 7 días, y nombran cuál.

#### Historial de las tasas

`monedas.tasa_a_usd` guarda solo la tasa de hoy; la tabla `historial_de_tasas` (migración `018`)
guarda las anteriores: una fila cada vez que cambia la tasa de una moneda, la fecha de su cotización
o su fuente. La anota un trigger de la base sobre `monedas`, no el código de la aplicación, así que
también queda anotado lo que escribe `bin/actualizar_tasas.php`, un script o un `UPDATE` hecho a mano
(el comando con `--simular` no escribe, y por eso tampoco anota). Un `UPDATE` que no cambia ninguna
de esas tres columnas no agrega filas.

- **Empieza el día de la migración**, con una fila por moneda con lo que tenía entonces (una tasa de
  ejemplo, si todavía no se cargaron las reales). Las tasas de antes no se pueden recuperar.
- Una fila de ejemplo (`cotizada_en` vacío) no se compara con una real: el «cambio» entre una cifra
  inventada y una verdadera no dice nada. Y mientras el historial real no llegue a 30 días atrás, el
  resumen no muestra cambio en 30 días.
- **No cambia ninguna cifra ya cargada**: las boletas, los pagos y las notas de crédito guardan su propia
  tasa (ver «La tasa de cada día»). Desde la migración `020` las filas **nuevas** la toman de este
  historial según su fecha; lo que ya existe no se toca.
- No se borra ni se limpia solo: es como mucho una fila por moneda por día, y solo se lee el historial de
  una moneda a la vez.

Con otro servicio, se pone su dirección en `TASAS_URL` (algunos piden una clave en la
URL; los mensajes de error muestran solo el servidor, nunca la clave, porque cron los
manda por mail). Sirve cualquiera que conteste `{"base": "USD", "rates": {"EUR": 0.86, ...}}`
(o `base_code`): ExchangeRate-API, Open Exchange Rates, Frankfurter. Y
`--archivo=tasas.json` lee el mismo formato de un archivo, para tasas que vengan de
otra parte (el banco central, el contador).

**La tasa de cada día.** Cada boleta, pago y nota de crédito guarda la tasa de su
moneda cuando se crea (`tasa_a_usd`, migración `011`), y los ingresos, los cobros, las
devoluciones, la segmentación y el LTV suman `monto × tasa` de cada fila. Un mes ya
cerrado da siempre la misma cifra, aunque la tasa se mueva después: actualizar las tasas
no toca lo que ya está cargado. Lo único que se valúa a la tasa de hoy es la **cartera
pendiente** (lo que todavía se debe), que es plata por cobrar. Cómo se llena:

- Un trigger de la base graba la tasa en cada alta que venga sin una, así que lo mismo da
  una boleta cargada en la app que un `INSERT` a mano o el seed. Una tasa que se pase
  explícita se respeta (una importación con su propia cotización). **Cuál tasa** (migración
  `020`, solo para filas nuevas): la de la **fecha de la fila** (`fecha_emision`, `fecha_pago`
  o `fecha` de la nota), es decir, la última cotización del historial hecha ese día o antes;
  si la fecha es de hoy o futura, o el historial no tiene nada de esa fecha o anterior (empieza
  con la `018`; una tasa de ejemplo no cuenta), la de `monedas`, la de hoy. Por eso un pago se
  convierte con la tasa de su fecha de pago y no con la de la boleta: la diferencia es la
  diferencia de cambio.
- Editar un monto o una fecha no vuelve a cotizar: la moneda no se puede cambiar.
- La nota de crédito toma el promedio, ponderado por monto, de las tasas de los pagos
  que devuelve, para que el cobro y la devolución se cancelen en USD aunque la tasa se
  haya movido; sin pagos, la del día.
- La primera vez que una moneda recibe una tasa real, las boletas, pagos y notas que se
  habían grabado con la de ejemplo pasan a esa tasa real (`--simular` dice cuántas
  filas son). Desde ahí ya no se mueven.
- **Límite:** el historial empieza con la migración `018` y solo guarda las cotizaciones que la
  base vio (una por corrida de `actualizar_tasas.php`). Una boleta de una fecha anterior a la
  primera cotización guardada queda con la tasa de hoy, y las filas que ya existían cuando se
  aplicó la `020` no se recotizan. Si hace falta la tasa exacta de fechas más viejas, falta
  cargar cotizaciones por día (las filas aceptan una tasa explícita).

### Pagos con fecha futura

El alta y la edición de un pago rechazan una fecha posterior a hoy. Una base que ya tenía datos puede traer alguno de antes; `php bin/pagos_futuros.php` los lista (no escribe nada y termina con 1 si hay alguno). Corregirlos —editar la fecha o anular el pago— lo decide una persona.

### Respaldos

Con `boletas`, `pagos` y clientes reales adentro, la base no se puede perder. El respaldo es
un comando pensado para cron, una vez por día:

```bash
php bin/respaldar.php                           # o: composer respaldar
php bin/respaldar.php --carpeta=/var/backups/cobros --dias=30
```

```
30 3 * * *  cd /ruta/al/proyecto && php bin/respaldar.php >/dev/null
```

(`>/dev/null` deja pasar solo la salida de errores, que es la que cron manda por mail.) Hace un
`pg_dump -Fc` (el formato propio de Postgres, comprimido) en `RESPALDOS_CARPETA` (por defecto,
`datos/dinamicos/respaldos/` del proyecto, que git ignora; conviene una carpeta fuera del proyecto) con el
nombre `base-AAAAMMDD-HHMMSS.dump` (hora UTC). Usa las mismas `DB_*` que la app, y necesita el
cliente de PostgreSQL (`pg_dump` y `pg_restore`, de una versión igual o mayor que la del
servidor; si no están en el `PATH`, `PG_DUMP` y `PG_RESTORE` dicen dónde).

Se cuida de lo que sale mal en silencio:

- El archivo se escribe como `.parcial` y recién se renombra cuando `pg_restore --list` lo
  puede leer y trae datos de tablas. Un fallo no deja un archivo a medias que parezca un
  respaldo; el comando termina con error (y cron manda el mail).
- Los respaldos viejos (más de `--dias`, 14 por defecto) se borran **solo después de un
  respaldo nuevo bueno**: si `pg_dump` falla durante semanas, no se van comiendo los anteriores.
  Solo se borran archivos con este nombre y de esta misma base, nunca un enlace ni algo de otra
  base.
- Si el respaldo nuevo pesa menos de la mitad que el anterior, el comando lo avisa por la
  salida de errores: puede ser una base vacía o dañada que se está «respaldando» bien.
- La carpeta queda en `0700` y los archivos en `0600` (tienen todos los datos), y la clave viaja
  en el entorno de `pg_dump`, no en su línea de comandos ni en ningún mensaje.

**Esto no alcanza solo:** un respaldo en el mismo servidor no sirve si el servidor se pierde. Hay
que copiar la carpeta a **otra máquina o a otro disco**, por ejemplo con otro cron que corra un
poco después (`rsync -a --ignore-existing /var/backups/cobros/ usuario@otra-maquina:/copias/cobros/`)
o con el almacenamiento externo que ya uses. Y un respaldo que nunca se restauró no es un respaldo:
probalo de vez en cuando.

**Restaurar** (probado: en una base nueva quedan los mismos datos, las migraciones anotadas, los
triggers, `migrar.php` dice «La base ya estaba al día» y las pantallas cargan):

```bash
# como superusuario de Postgres:
createdb -O cobros_app cobros_restaurada
# con el usuario de la app:
pg_restore --no-owner --host=127.0.0.1 --username=cobros_app --dbname=cobros_restaurada ARCHIVO.dump
```

Después se apunta la app a esa base (`DB_NAME`) o se la renombra por la original, con la app parada.
El respaldo no lleva dueños ni permisos (`--no-owner --no-privileges`): los objetos quedan a nombre
de quien restaura.

### Esquema de la base

En cada despliegue: `php bin/migrar.php` (o `composer migrar`). Aplica en orden
las migraciones de `datos/estaticos/migraciones/` que la base todavía no tenga (quedan
anotadas en `migraciones_aplicadas`) y no hace nada si ya está al día. **Una sí borra
datos: la `021`** elimina las fechas de nacimiento de clientes y visitantes y deja solo el rango de
edad, así que en una base con datos hay que correr `php bin/respaldar.php` antes de migrar; las demás no
borran datos. `recrear_con_datos_de_ejemplo.php`, en cambio, es solo para desarrollo: borra todo, y sin
`APP_ENV=dev` se niega a correr.

Si la base se creó antes de que existieran las migraciones (con el viejo
`database/schema.sql`), la primera vez corré `php bin/migrar.php --baseline`:
marca la migración inicial como aplicada sin ejecutarla (esas tablas ya existen) y
aplica las demás.

**Catálogo de países y monedas.** Lo carga la migración `005` junto con el resto del
esquema, y la `014` lo corrige (242 países y territorios y 155 monedas), así que una base
nueva queda lista para dar de alta clientes sin ningún paso aparte. Una base migrada antes
de la `005`, que quedó sin catálogo, lo recibe en la siguiente corrida de `migrar.php`; y
aplicarla sobre una base que ya lo tiene no pisa nada. Las `tasa_a_usd` que carga son de
ejemplo: antes de confiar en los reportes consolidados en USD hay que cargar las reales con
`php bin/actualizar_tasas.php` (ver «Tasas de cambio»).

La `014` corrige lo que la `005` tenía desactualizado o incompleto: Zimbabue pasa al ZiG
(`ZWG`, que reemplazó al `ZWL` en 2024) y Bulgaria al euro (desde el 1 de enero de 2026);
agrega a Liechtenstein, el único miembro de la ONU que faltaba, y los territorios habitados
con código ISO 3166-1 propio (Puerto Rico, Guam, Aruba, Gibraltar, Polinesia Francesa…), con
las monedas que usan. `ZWL` y `BGN` se quedan en el catálogo: las boletas y los pagos que ya
se cobraron en ellas las siguen usando, y desde la `016` se cotizan por su equivalencia fija con
su reemplazo en vez de depender de que la fuente las siga trayendo (si no, quedaban «pendientes»
para siempre en las pantallas). Un cliente que ya existía conserva su país, y sus boletas nuevas
salen en la moneda nueva. Los territorios sin población permanente y el Sahara
Occidental no están. **Cotejo con ISO (15 de noviembre de 2026).** Se comparó el catálogo con la
lista vigente de ISO 4217 que publica SIX (la agencia de mantenimiento,
`six-group.com/dam/download/financial-information/data-center/iso-currrency/lists/list-one.xml`) y
con ISO 3166-1 (paquete `pycountry` 26.2.16). Monedas: las 153 vigentes del catálogo (son 155 con `BGN` y `ZWL`) están en la lista y sus
decimales coinciden todas; no están `SVC` (El Salvador usa el dólar) ni `VED` (el bolívar digital:
Venezuela usa `VES`), y `BGN` y `ZWL` ya no figuran en ISO, pero se conservan por lo que ya se cobró en
ellas (migraciones `014` y `016`). Países: son los 249 de ISO 3166-1 menos los ocho sin población
permanente que se dejaron fuera a propósito (Antártida, Isla Bouvet, Islas Heard y McDonald, Territorio
Británico del Océano Índico, Georgias del Sur, Tierras Australes Francesas, Islas Menores Alejadas de
EE. UU. y Sahara Occidental), más Kosovo (`XK`, un código que ISO no asignó y que se usa por convención,
con el euro). La moneda de cada país coincide con la de ISO 4217 en todos los que la lista nombra;
Palestina (`ILS`) no aparece en ella. El cambio de moneda de un país es un `UPDATE paises SET
moneda_codigo = ...` en una migración nueva. La mayoría de edad de los países
nuevos es 18, salvo Puerto Rico, que es 21 según su código civil (migración `017`).

**Decimales de cada moneda.** `monedas.decimales` guarda los de ISO 4217: 0 para el yen, el
won, el peso chileno o los francos CFA; 3 para los dinares y el rial omani; 2 para el resto.
La aplicación hace con ellos lo siguiente: en las monedas **sin decimales** los montos de
boletas y pagos tienen que ser enteros (`ValidacionDeMontos::montoCabeEnLosDecimales()`; la edición y el
alta de un pago piden `step="1"`) y se muestran sin decimales (`dinero_en_moneda()`); un monto viejo
que traiga centavos se sigue mostrando con ellos. Las monedas de **3 decimales** (dinar kuwaiti,
bahreiní, jordano, iraquí, libio y tunecino, y el rial omaní) guardan y muestran las milésimas
completas desde la migración `019`: `boletas.monto`, `pagos.monto` y `notas_credito.monto` son
`NUMERIC(15, 3)` (el mismo tope de doce dígitos enteros), el campo del formulario pide
`step="0.001"` y `Peticion::monto()` lee tres decimales **solo** si la moneda de la boleta o del
pago los tiene. `MonedaRepository::decimales()` devuelve el dato ISO (0, 2 o 3).

**Rango de edad, no fecha de nacimiento** (migración `021`). La base **no guarda la fecha de
nacimiento** de nadie: ni de los clientes ni de los usuarios del funnel. La fecha que se escribe en
el alta se usa una vez, para comprobar la mayoría de edad del país, y se descarta; en
`clientes.rango_de_edad` (y `usuarios_funnel.rango_de_edad`) queda el tramo de `RangoEdad`:
«Menor de 18» (solo en el funnel), «18-24», «25-34», «35-44», «45-54», «55-64» y «65+». Lo que eso
cambia:

- **El tramo es el de la fecha del alta y no envejece**: quien tenía 24 y cumple 25 sigue en «18-24».
  En lo que ya existía cuando se aplicó la migración, es el del día en que corrió. Es el precio de no
  guardar la fecha. Para que se vea cuánto pudo moverse, la migración `023` guarda **desde cuándo es el
  tramo** (`rango_de_edad_al`): el día del alta, o el de la `021` en lo que ya existía. La ficha dice
  «Rango de edad (calculado el AAAA-MM-DD)» y, si es de hace más de un año, que puede haber cambiado. No se
  recalcula: en «18-24» hay gente de 18 a 24 y no se sabe cuándo cambia de tramo, y guardar el año de
  nacimiento volvería a ser un dato personal.
  Si alguien sabe que el tramo ya no es el de hoy, lo corrige en la ficha, con «Corregir rango de edad»: elige
  entre los tramos de adulto (nunca «Menor de 18»), no se pide la fecha de nacimiento, el tramo pasa a ser «calculado
  hoy» y la auditoría anota «rango de edad 25-34 -> 35-44» sin ningún dato personal. Un cliente anonimizado no se edita.
- **La fecha se borra y no se recupera**, pero los respaldos hechos antes de la `021` (`bin/respaldar.php`)
  todavía la tienen: si la idea es dejar de guardarla, hay que depurarlos según la retención que se
  quiera.
- La edad de **cada país** ya no la puede comprobar la base, porque «18-24» no dice si son 18 o 21: la
  exige `ClienteRepository::crear` con la fecha exacta (`ClienteMenorDeEdad`), y un `INSERT` directo
  que se salte la app solo está frenado por el trigger `exigir_cliente_adulto`, que rechaza el tramo
  «Menor de 18». Un cambio de país de un cliente tampoco se puede revisar; la app no tiene ese flujo, y
  si se agrega tiene que pedir la fecha de nuevo.
- Una base con clientes que ya eran menores no frena la migración, y siguen siendo editables en lo demás.

**Anonimizar un cliente** (migración `022`). En la ficha del cliente, «Anonimizar cliente» pide escribir su
email para confirmar y borra su **nombre, email y ciudad** (quedan «Cliente anonimizado #id», un email
`anonimizado-id@anonimizado.invalid` que sigue siendo único, y «(anonimizada)»). Con él se anonimiza su usuario
del funnel (nombre y email) y se reescribe, sin esos datos, la auditoría del alta del cliente y la de lo que se le cargó (migración `024`: «Boleta #5 para …»,
«Pago #7 de …» y las devoluciones de sus notas llevaban su nombre). Esas entradas se buscan por lo que es **suyo** (el cliente de cada
boleta, pago o nota), no por el nombre en todo el texto: dos clientes pueden llamarse igual. Las anonimizaciones hechas antes de la `024` no
se corrigen solas: hay que deshacerlas (si no venció el plazo) y volver a anonimizar. **Quedan** su país,
idioma, género, rango de edad y todas sus boletas, pagos y notas: las cifras, la cartera y la segmentación no
cambian (salvo el top de ciudades, donde pasa a una ciudad «(anonimizada)»). Un cliente anonimizado no recibe boletas
ni pagos nuevos (trigger `exigir_cliente_no_anonimizado`), no sale en los desplegables, y sus boletas se pueden
anular como siempre.

- **Se puede deshacer 7 días** (`AnonimizacionRepository::PLAZO_DIAS`). Los originales se guardan aparte, en
  `datos_anonimizados` y `datos_anonimizados_funnel`, con su `vence_en`; la ficha ofrece «Deshacer la anonimización»
  hasta entonces. Si el email original lo tomó otro cliente mientras tanto, deshacer avisa y no cambia nada.
- **También por comando**, cuando alguien lo pide por escrito: `php bin/anonimizar.php ID --confirmar=EMAIL` (el mismo email que
  pide la pantalla), `--simular` para ver si se podría sin cambiar nada y `--deshacer`. Hace lo mismo que el botón
  (`AnonimizacionRepository::anonimizarYAuditar`), anota en la auditoría que fue «por la línea de comandos» y **nunca imprime
  nombre, email ni ciudad**. Termina con `0` si hizo lo pedido, `1` si no se pudo (no existe, ya estaba anonimizado, el email no es el
  suyo, venció el plazo) y `2` si los argumentos están mal.
- **Pasado el plazo es definitivo**: `php bin/purgar_anonimizados.php` borra los originales vencidos. Va en el cron, una
  vez por día (`17 3 * * *  cd /ruta/cobros-ingresos-funnels && php bin/purgar_anonimizados.php`). Sin ese cron los
  datos personales **siguen guardados** después de los 7 días, aunque la pantalla ya no ofrezca deshacer.
- Durante el plazo los datos personales siguen en la base (en esas dos tablas): es el precio de poder arrepentirse. Y
  **los respaldos hechos antes de anonimizar los conservan**: si hace falta que desaparezcan de verdad, hay que
  depurarlos según la retención que se quiera.
- La auditoría registra «anonimizar» y «deshacer» con el id del cliente, sin ningún dato personal.

**Mayoría de edad.** La app rechaza a un cliente que no haya cumplido la edad de
mayoría de **su país** al crearlo (el controlador lo valida antes y dice cuál es la edad;
`ClienteRepository::crear` lo vuelve a exigir para cualquier otro camino de la app; el trigger de la
base cubre solo el tramo, ver arriba).
La edad es `paises.mayoria_de_edad` (migración `010`): 18 en casi todos, 19 en
Canadá, Corea del Sur y Argelia, 20 en Tailandia, 21 en Singapur, Egipto, Emiratos
Árabes Unidos, Kuwait, Bahréin, Honduras y Puerto Rico (migración `017`). **Esa lista no es asesoría legal**: hay
países donde la edad depende del acto o de la región, y quedaron en 18, con dudas,
Estados Unidos (19 en Alabama y Nebraska, 21 en Mississippi), Nueva Zelanda,
Indonesia, Túnez, Camerún, Nicaragua y Bolivia. Antes de atender clientes de esos
países hay que revisarlos con quien responda por lo legal; corregirlo es una fila,
sin tocar código: `UPDATE paises SET mayoria_de_edad = 21 WHERE codigo = 'US';`
(la base acepta de 16 a 25). El alta nombra al país en el rechazo («en Tailandia,
20 años cumplidos») y el formulario lista los países que no son de 18; el selector
de fecha topa en la edad más baja, porque no sabe todavía el país elegido.

Lo que hay que decidir sobre estos datos (qué se guarda, la edad de cada país, cuánto se conservan los respaldos, quién ve el panel) está
junto en [`docs/DECISIONES-DE-DATOS-PERSONALES.md`](docs/DECISIONES-DE-DATOS-PERSONALES.md).

Ni cambiar la edad de un país ni la migración `021` revisan, cambian o borran a los
clientes que ya existían. Sin la fecha ya no se puede encontrar a quien no llegue a la edad de su
país; solo a los que están en «Menor de 18»:
`SELECT id, nombre FROM clientes WHERE rango_de_edad IN ('Menor de 18', 'Fecha inválida');`
(el Dashboard también muestra a los menores de 18 en el tramo «Menor de 18» de la
segmentación por edad). Los visitantes del funnel pueden ser menores: un lead no es
un cliente, pero no puede convertirse.

Un cambio de esquema nuevo —o un país o una moneda nuevos— va en un archivo nuevo
con el número siguiente (`NNN_descripcion.sql`). Una migración que ya corrió en
alguna base no se edita.

### Estado del sistema

Para saber en una mirada si el panel está sano, antes y después de un despliegue o desde cron:

```bash
php bin/estado.php                         # o: composer estado
php bin/estado.php --carpeta=/var/backups/cobros
```

```
OK        Base de datos    PostgreSQL 16.4, responde
OK        Migraciones      al día (18 aplicadas)
ATENCIÓN  Tasas de cambio  todas son de ejemplo, no reales: los totales en USD no valen. Corra php bin/actualizar_tasas.php
OK        Respaldos        el último: cobros-20261112-031500.dump, hace 9 h, 2.1 MB
OK        Anonimizados     sin datos originales vencidos por purgar

Hay algo que atender.
```

Solo lee: no migra, no actualiza tasas ni respalda. Termina con `0` si todo está en orden, con `1` si algo
pide atención (o la base no responde) y con `2` si los argumentos están mal, así que sirve de comprobación
de monitoreo. Qué considera «atención»:

- **Base de datos**: no responde. Es lo único que se muestra entonces: sin base no se puede mirar lo demás.
- **Migraciones**: hay alguna sin aplicar (dice cuáles: `php bin/migrar.php`).
- **Tasas de cambio**: todas son de ejemplo; o la cotización más reciente tiene más de 7 días (la
  actualización diaria dejó de correr); o una moneda con boletas o pagos tiene una tasa de ejemplo o
  de más de 7 días (las mismas que avisan las pantallas).
- **Respaldos**: no hay ninguno en la carpeta (`RESPALDOS_CARPETA`, o `datos/dinamicos/respaldos/` del proyecto) o el último es
  de hace más de 36 horas: con el cron diario, un día entero sin respaldar. Mide por el nombre del archivo
  (la hora en que se hizo), no por su fecha, que cambia al copiarlo.
- **Anonimizados**: hay clientes anonimizados cuyo plazo para deshacer venció y cuyos datos originales siguen
  guardados: el cron de `bin/purgar_anonimizados.php` no está corriendo (ver «Anonimizar un cliente»).

No comprueba que el servidor web proteja el panel (eso es `bin/comprobar_acceso.php`, que se corre desde
afuera con la dirección pública), ni que los respaldos se puedan restaurar, ni que haya una copia en otra
máquina: ver «Respaldos» y «Antes de exponerlo».

Las cuatro líneas de cron del panel (tasas, respaldo, purga de anonimizados y esta alarma) están juntas en
[`deploy/cobros.cron`](deploy/cobros.cron), con una prueba (`tests/Unit/CronTest.php`) que comprueba que cada
comando existe, que no se pisan las horas y que el respaldo y la alarma miran la misma carpeta.

Para que avise solo, un cron que deje pasar únicamente lo que pide atención. Cron manda por correo (al
`MAILTO`) lo que el trabajo imprime, y `estado.php` imprime siempre, así que el `>/dev/null` de los otros
comandos no sirve aquí: se filtra por el código de salida.

```
17 7 * * *  cd /ruta/al/proyecto && { out=$(php bin/estado.php) || echo "$out"; }
```

El informe se imprime solo si el comando terminó con `1` (hay algo que atender); con `0` no sale nada y no
llega ningún correo. Sin archivo temporal, y si el `cd` falla tampoco imprime una línea en blanco.

**Dependencias.** En producción la app no usa paquetes de Composer: solo PHP y sus extensiones `pdo`,
`pdo_pgsql`, `mbstring` y `ctype` (`composer.json` las exige; en Ubuntu, `php-pgsql` y `php-mbstring`). Lo que baja Composer es PHPUnit y PHPStan, de desarrollo (`composer install --no-dev` no instala
nada). `composer auditar` (o `composer audit --locked`) revisa el `composer.lock` contra los avisos de
seguridad conocidos; al escribir esto (12 de noviembre de 2026) no había ninguno. No está en la CI a propósito:
un aviso nuevo sobre una herramienta de desarrollo rompería cualquier PR que no tiene nada que ver. Conviene
correrlo de vez en cuando y antes de un despliegue; Dependabot ya propone las actualizaciones.

### Otros puntos

Dos cosas que la app ya resuelve por su cuenta pero vale saber:

- **Errores**: `public/index.php` fuerza `display_errors=0` y registra un
  manejador global (`App\Nucleo\ManejadorDeErrores`) que manda el detalle de cualquier
  excepción no capturada a `error_log()` — nunca a la respuesta. Dónde
  termina ese log depende de tu `php.ini`/pool de FPM (`error_log` de PHP);
  configuralo a un archivo real en producción en vez del default.
- **Backups**: `bin/respaldar.php`, con cron, rotación y comprobación del archivo
  (ver «Respaldos»). Falta, y es cosa del servidor, copiarlos a otra máquina.
- **Estado**: `bin/estado.php` dice si la base, las migraciones, las tasas y los respaldos están en orden
  (ver «Estado del sistema»).

## Tests y análisis estático

```bash
composer test        # o: ./vendor/bin/phpunit
composer analyse     # PHPStan, nivel 8
```

Hay tres suites:

- `tests/Unit`: sin base de datos.
- `tests/Integration`: contra la base de las variables de arriba (corré el seed
  primero). La mayoría corre dentro de una transacción que se deshace al terminar,
  así no deja datos ni ve los de otro test. Cuatro no pueden: `AnulableTest` necesita
  una segunda conexión, que no vería lo que no se commiteó; `ZonaHorariaTest` abre
  conexiones propias y cambia la zona horaria del proceso; `DatabasePersistenteTest`
  maneja sus propias conexiones persistentes (comprueba que una transacción abierta
  no se le filtra a la petición siguiente); y `DatabaseTransaccionTest` prueba el
  commit y el rollback de verdad. Los cuatro dejan todo como estaba al terminar.
- `tests/Http`: levanta la app con `php -S` y la recorre por HTTP como un navegador
  (CSRF, formularios, redirecciones). Cubre lo que los otros no alcanzan: el
  cableado de `public/index.php` y los controllers. Lo que crea se borra al terminar.
  `ConcurrenciaTest` es la excepción en cómo corre: levanta **dos servidores** (dos procesos
  de `php -S`, cada uno con su conexión a la base) y les manda dos peticiones a la vez, de
  dos sesiones distintas: dos pagos que juntos superan el saldo de la boleta (solo uno
  entra), un pago que llega mientras se anula la boleta (queda dentro de la nota de crédito o
  se rechaza) y dos anulaciones simultáneas (una sola nota). Prueba el flujo completo: si un
  controlador deja de tomar el candado de la boleta, o valida antes de tomarlo, falla,
  cosa que las piezas de `AnulableTest` no ven. Para que el solapamiento no dependa de la
  suerte, un trigger temporal duerme 0,8 s al insertar en `pagos` o `notas_credito` (lo
  borra al terminar); con el candado el resultado es el mismo en cualquier orden, así que no
  falla por lentitud. No usa `PHP_CLI_SERVER_WORKERS`: los trabajadores comparten el socket y
  uno puede atender las dos peticiones una tras otra. No cubre editar una boleta o un pago
  mientras se paga.

PHPStan corre en nivel 8, el que revisa los nulos (por ejemplo, el resultado de un
`porId()` usado sin chequear que la entidad exista). Las excepciones están
explicadas en `phpstan.neon`.

La CI (`.github/workflows/pruebas-cobros-ingresos-funnels.yml`, en la raíz del
repositorio) corre en los pull requests y en `master` cada vez que cambia algo de
este proyecto: sintaxis, PHPStan, las migraciones sobre una base vacía, el seed y
las tres suites, contra un Postgres 16, en PHP 8.3 (el mínimo), 8.4 y 8.5.

## Estructura

```
public/            front controller (index.php) + CSS
src/
  Controllers/       un controlador por sección (dashboard, boletas —la pantalla
                      «Cobros e ingresos», `?page=cobros`— y sus correcciones —editar, anular—, cobranza, flujo de caja, pagos,
                      notas de crédito, funnel, cohortes, clientes y sus correcciones —anonimizar, rango de edad—, tasas de cambio, auditoria). Todas las páginas son públicas, no hay
                      login (ver `_Garbage/README.md`).
  Operaciones/        lo que un controlador hace bajo candado y en una transacción:
                      registrar, editar y anular un pago (`RegistroDePago`, `EdicionDePago`,
                      `AnulacionDePago`), dar de alta, editar y anular una boleta (`AltaDeBoleta`, `EdicionDeBoleta`,
                      `AnulacionDeBoleta`, con su nota de crédito), dar de alta a un cliente y corregir su rango
                      (`AltaDeCliente`, `CorreccionDeRango`) y anotar la devolución de una nota de crédito
                      (`DevolucionDeNota`). El controlador lee la petición y muestra el resultado; cada operación devuelve el mensaje
                      del formulario o el destino de la redirección.
  Exportaciones/      cada CSV que se descarga (`CsvDePagos`, `CsvDeBoletas`, `CsvDeCobranza`,
                      `CsvDeCohortes`, `CsvDeFlujoDeCaja`, `CsvDeNotasDeCredito`, `CsvDeTasas`): el nombre del archivo, los encabezados
                      y la fila de cada registro; el controlador solo lee los filtros y llama a `Descarga::csv`.
  Repositories/       las consultas a la base, en una carpeta por entidad:
                        Boletas/    BoletaRepository (guardar, leer, anular) y ListadoDeBoletas (el listado de
                                    Cobros y su CSV; el porqué de sus reglas, en
                                    [`docs/LISTADO-DE-BOLETAS.md`](docs/LISTADO-DE-BOLETAS.md))
                        Pagos/      PagoRepository y ListadoDePagos (el listado por período y cliente y su CSV)
                        Notas/      NotaCreditoRepository (las devoluciones que se emiten al anular una boleta ya
                                    cobrada; anotar que se devolvió es un UPDATE que solo pasa si seguía
                                    pendiente) y ListadoDeNotas (el listado por estado y su CSV)
                        Clientes/   ClienteRepository, SelectoresDeCliente (los desplegables de alta),
                                    RangoDeEdadDeCliente (corregirlo a mano), AnonimizacionRepository
                                    (anonimizar y anotarlo), AuditoriaAnonimizada (saca y devuelve el nombre en la
                                    auditoría), RestauracionDeCliente (deshacerlo dentro del plazo) y
                                    PurgaDeAnonimizados (borrar los originales vencidos y contarlos)
                        Cartera/    lo que falta cobrar: CarteraAbierta (la antigüedad; su `saldosAbiertosSql()` es
                                    la única definición de cartera), CobranzaRepository (por cliente, con los
                                    totales, los alcances y los órdenes), ListadoDeCobranza (ese listado y su CSV),
                                    FlujoDeCajaRepository (por mes de vencimiento), AtrasoHabitual (el de cada
                                    cliente) y ArmadoDeCubetas (completa los meses). El porqué de la cartera
                                    está en [`docs/CARTERA-ABIERTA.md`](docs/CARTERA-ABIERTA.md)
                        Funnel/     FunnelRepository (resumen por etapa, serie mensual, recorrido de un cliente),
                                    ConversionPorDimension (por canal, país, género y edad), CohortesDeConversion e
                                    IngresosPorCanal
                        Reportes/   IngresosYCobrosRepository (kpis, por mes, por método de pago),
                                    DevolucionesEnReportes (lo que se resta por notas de crédito),
                                    SegmentacionRepository (top país/ciudad/idioma/género/edad) y LtvRepository (LTV por
                                    cohorte; su `cobradoNetoPorClienteSql()` es la única definición de «cobrado» de un cliente)
                        Catalogos/  MonedaRepository, PaisRepository y HistorialDeTasasRepository (el porqué
                                    de sus reglas, en [`docs/HISTORIAL-DE-TASAS.md`](docs/HISTORIAL-DE-TASAS.md))
                        Auditoria/  AuditoriaRepository (el `auditar()` que usan todos) e HistorialDeAuditoria (la
                                    pantalla, paginada por cursor)
                      Sueltos quedan los tres traits que comparten varias: Consultas (la conexión y `filas()`, `fila()`,
                      `valor()` y `ejecutar()`: preparar, ejecutar y leer una consulta con parámetros), ConsultasEnRango
                      (lo mismo para las consultas por período, con `:desde`/`:hasta`) y Anulable (el candado de la fila,
                      `bloquear()`, y el soft-delete de boletas y pagos: un único UPDATE ... WHERE NOT anulada que devuelve si fue esa llamada la que anuló;
                      chequear antes en PHP dejaba pasar dos anulaciones simultáneas), testeado
  Respaldo/             RespaldoDeLaBase: el pg_dump con comprobación y rotación
                        (bin/respaldar.php), testeado con pg_dump de verdad; la parte de
                        los programas (ClienteDePostgres: pg_dump y pg_restore --list, con
                        la clave solo en el entorno) y la de la carpeta (CarpetaDeRespaldos:
                        listar y borrar los viejos) son sus dos piezas, y TamanoDeRespaldo dice el peso y cuándo
                        uno pesa menos de la mitad del anterior
  Estado/               EstadoDelSistema: las cinco comprobaciones de bin/estado.php
                        (las de tasas y respaldos, en ComprobacionDeTasas y ComprobacionDeRespaldos)
  Acceso/               ComprobadorDeAcceso: pide el panel sin credenciales y dice si
                        el servidor web lo protege (bin/comprobar_acceso.php),
                        testeado con un php -S que hace de panel; DireccionDelPanel valida la
                        dirección y PedidoSinCredenciales hace el GET, y él decide qué dice cada estado
  Desarrollo/           SOLO desarrollo: lo que usa bin/recrear_con_datos_de_ejemplo.php para
                        inventar datos: ClientesDeEjemplo, CobrosDeEjemplo y AnulacionesDeEjemplo los generan,
                        FilasDeEjemplo los inserta, y Azar, Perfiles y Formato ayudan; todo el azar sale de mt_rand()
                        para que la misma fecha dé siempre los mismos datos (SeedReproducibleTest)
  Tasas/                las tasas de cambio reales: RespuestaDeTasas lee el JSON
                        de una fuente, DescargaDeTasas lo baja (solo https, sin
                        redirecciones) y ActualizadorDeTasas valida y guarda (con
                        ComprobacionDeLaFuente, que mira que la fuente alcance, TasaPropuesta, que
                        compara cada tasa con la actual, AuditoriaDeTasas, el texto de la auditoría,
                        MonedasReemplazadas, que deriva las monedas que otra reemplazó, y
                        ReexpresionDeTasas, que vuelve a expresar con la primera tasa real las
                        filas grabadas con la de ejemplo);
                        todo testeado sin salir a la red
  Nucleo/Argumentos.php       los argumentos de los comandos de bin/: lo que no se entiende termina con error
                        sin hacer nada
  Nucleo/Database.php         conexión PDO a PostgreSQL (config por env vars, misma zona
                        horaria para PHP y Postgres) y transaccion(), anidable; el porqué de la
                        conexión persistente, el reintento y la zona horaria está en
                        [`docs/CONEXION-A-LA-BASE.md`](docs/CONEXION-A-LA-BASE.md)
  Nucleo/Transaccion.php      correr una operación en una transacción o, si ya hay una abierta, en un
                        SAVEPOINT: lo que transaccion() de Database hace por dentro
  Nucleo/Config.php           variables de entorno: obligatorias fuera de desarrollo,
                        zona horaria IANA validada, testeado
  Nucleo/CredencialesDeLaBase.php   las DB_* con sus valores de desarrollo y el sslmode validado; las usan
                        Database y RespaldoDeLaBase
  Nucleo/ArchivoDeEntorno.php   el .env del servidor: solo las variables de una lista cerrada
                        (nunca APP_ENV), formato NOMBRE=valor; Config lo lee después del entorno
  Nucleo/UrlDeLaBase.php      DATABASE_URL desarmada en DB_HOST, DB_PORT, DB_NAME, DB_USER,
                        DB_PASSWORD y DB_SSLMODE; una URL mal armada falla sin repetir la clave
  Nucleo/Migrador.php          aplica datos/estaticos/migraciones/ y recuerda cuales corrieron
  Nucleo/ConexionSegura.php    detecta HTTPS (directo o detras de proxy), testeado
  Nucleo/ManejadorDeErrores.php      red de seguridad para excepciones no capturadas
                        (loguea el detalle, nunca lo muestra), testeado
  Http/EnvioUnico.php        token de un solo uso de los formularios de alta: un doble
                        clic no crea dos pagos ni dos boletas, testeado
  Http/EscritorCsv.php       escribe filas en CSV (RFC 4180) y neutraliza las celdas que una
                        planilla tomaría por fórmula, testeado
  Http/Descarga.php          la respuesta de una exportación (headers de archivo adjunto y
                        sin caché, marca UTF-8, y las filas de a una)
  Http/Csrf.php              token CSRF por sesión propia (no depende de ningún login),
                        verificado en Router (testeado)
  Http/CabecerasDeSeguridad.php   headers de seguridad de cada respuesta, testeado
  Http/Peticion.php           lo que comparten los controllers: id de la ruta, 404 si
                        no existe, 409 si hay conflicto (ej. anulado), el monto
                        del formulario (0 si no es un monto) y redirigir() (la
                        redirección y el exit en un solo lugar),
                        testeado
  Http/PedidoHttp.php   un GET a otro servidor sin seguir redirecciones: lo comparten DescargaDeTasas
                        y PedidoSinCredenciales
  Http/Router.php       el enrutador: verifica el token CSRF de cada POST y despacha la pantalla
  Vista/Etiquetas.php         traduce estado de boleta/metodo de pago/canal a su
                        etiqueta en español, en un solo lugar para no repetir
                        el mismo array en cada vista que los muestra, testeado
  Vista/Paginacion.php        helper de paginación (página/offset/total, testeado) y
                        consultar(), el esqueleto único de los listados paginados
                        (contar, acotar la página, traer solo esa), y recorrer(), lo
                        mismo sin paginar: todas las filas de la consulta, para exportar;
                        testeado
  Vista/RecorridoDeFilas.php  lo que hay detrás de recorrer(): las filas de a mil con un
                        cursor de PostgreSQL, sin tenerlas juntas en memoria
  Vista/CeldaNumerica.php     un número de una celda de CSV con los decimales que se le piden
                        (los de su moneda: `1500` en yenes, `1500.000` en dinares): lo
                        escribe EscritorCsv; testeado
  Vista/Avisos.php             los mensajes cortos de arriba de una pantalla
                        (views/_avisos.php): los avisos de filtro y la
                        confirmación de lo que acaba de hacerse, que llega por
                        la redirección (?creada=ID, ?creado=ID...), testeado
  Vista/View.php, Vista/funciones_de_vista.php   (los helpers que usan las vistas:
                        e(), la única forma de escapar HTML en una vista —EscapadoDeLasVistasTest
                        falla si vuelve htmlspecialchars()—, tarjeta_kpi(), fila_vacia() y etiqueta_de_mes();
                        el resto, por tema en Vista/funciones/: dinero.php, tasas.php, variaciones.php,
                        enlaces.php y graficos.php; composer los carga todos, en `autoload.files`)
  Dominio/EstadoBoleta.php      calculo puro de saldo/estado de una boleta (testeado)
  Dominio/Dinero.php            montos en milésimas enteras, para compararlos sin el ruido de
                        la coma flotante, y el monto de un texto de formulario
                        (solo digitos y punto decimal) (testeado); el porqué de cada regla de
                        montos está en [`docs/DINERO.md`](docs/DINERO.md)
  Dominio/MayoriaDeEdad.php     la regla de que no se admiten clientes que no hayan cumplido
                        la edad de mayoría de su país (años cumplidos, como age()
                        de Postgres) y el tope del campo de fecha de nacimiento del
                        alta; ClienteRepository la vuelve a exigir con la fecha
                        exacta, antes de guardar (la base ya no tiene la fecha,
                        migración 021), testeado
  Dominio/ClienteMenorDeEdad.php  la excepción de ClienteRepository::crear cuando la fecha exacta
                        no alcanza la mayoría de edad del país
  Dominio/ReglasDePago.php,
  Dominio/ReglasDeCliente.php    las reglas del alta de un cliente (campos, país, edad, casilla de
                        restricciones, género y segmento) como función pura, testeado; el porqué de cada
                        regla, en [`docs/REGLAS-DE-CLIENTE.md`](docs/REGLAS-DE-CLIENTE.md)
  Dominio/ReglasDeBoleta.php     las reglas de negocio de un pago y de una boleta (que el
                        monto no pase del saldo, que la fecha cuadre, los campos
                        del formulario...) como funciones puras que comparten el
                        alta y la edición; los controllers solo deciden qué hacer
                        con el resultado, testeado sin HTTP ni base; el porqué de cada regla
                        de pago está en [`docs/REGLAS-DE-PAGO.md`](docs/REGLAS-DE-PAGO.md)
  Dominio/Validacion.php         chequeos repetidos entre formularios: campos
                        obligatorios vacios, ids y mensaje de email duplicado,
                        testeado
  Dominio/ValidacionDeMontos.php  si un monto entra en la columna y en los decimales de
                        su moneda (tope, minimo y fraccion), testeado
  Dominio/ValidacionDeTextos.php  largos maximos de los textos libres y formato de
                        email, testeado
  Dominio/ValidacionDeFechas.php  fechas que existen (Y-m-d) y que no son futuras,
                        testeado
  Dominio/FechaDeDevolucion.php el día en que se devolvió la plata: devuelve la fecha
                        ya validada o lanza una excepción con el mensaje para
                        la pantalla (entre la nota y hoy), como Dinero::milesimas()
  Dominio/RangoEdad.php         el tramo de edad (Menor de 18, 18-24, 25-34, ...)
                        de una fecha de nacimiento (deFecha(), años cumplidos
                        como age()); se calcula al dar de alta y se guarda en
                        rango_de_edad, que agrupan segmentacion y funnel. Una
                        fecha posterior a hoy sale como "Fecha inválida"
  Consulta/Busqueda.php          el texto de un buscador listo para un `ILIKE` (escapa el `%` y
                        el `_`), testeado
  Consulta/Filtros.php            lo que una lista lee de la URL: el texto del cliente y una
                        opción de una lista cerrada (estado, alcance, orden), con
                        el valor por defecto y si hay que avisar que no existe,
                        testeado
  Consulta/FiltroDePeriodo.php    el periodo y el rango Desde/Hasta de las pantallas con
                        filtro de fechas: una sola lista de periodos, y lo que
                        se pidio por URL y no se pudo respetar (un periodo que
                        no existe, un rango al reves) se avisa, testeado
  Consulta/RangoPersonalizado.php   el rango Desde/Hasta: lo tipeado, si vale y por qué se ignora
  Consulta/RangosDeFechas.php     la aritmética de esos periodos: el rango de los últimos N meses,
                        restar meses sin desbordar el día, el rango anterior y el del año anterior
datos/
  estaticos/            (no cambia sola: va con el código y con git)
    datos-de-ejemplo.php  nombres, ciudades, idiomas y pesos que sortea bin/recrear_con_datos_de_ejemplo.php
    migraciones/        el esquema, el catálogo de ~240 países y sus monedas
                        (ISO 4217), los índices y la regla de mayoría de edad,
                        en cambios numerados (001 = esquema inicial, 002 =
                        el envío único de los formularios, 003 = la vista
                        boletas_con_saldo, 004 = valores cerrados, 005 =
                        catálogo, 006 y 008 = índices, 007 = mayoría de edad,
                        009 = origen de las tasas de cambio, 010 = mayoría de
                        edad de cada país, 011 = la tasa de cambio de cada día,
                        012 = la fecha de devolución de cada nota de crédito,
                        013 = las fechas del funnel en orden, 014 = correcciones
                        del catálogo de países y monedas, 015 = email único sin
                        importar mayúsculas, 016 = monedas reemplazadas, 017 =
                        mayoría de edad de Puerto Rico, 018 = el historial de las
                        tasas de cambio, 019 = montos con tres decimales, 020 = la tasa de
                        la fecha de cada fila nueva, 021 = solo el rango de edad, 022 = anonimizar
                        clientes, 023 = la fecha del rango de edad, 024 = la auditoría de lo cargado a un cliente
                        anonimizado, 025 = un solo registro del funnel por cliente)
  dinamicos/            (lo que genera la propia app; git lo ignora)
    respaldos/          donde bin/respaldar.php deja los pg_dump si no se fija RESPALDOS_CARPETA
bin/                    los comandos, todos con `php bin/<comando>.php`:
  migrar.php             aplica las migraciones pendientes (en cada despliegue)
  respaldar.php          respalda la base con pg_dump y borra los viejos (cron, una vez
                        por día; ver «Respaldos»)
  comprobar_acceso.php   comprueba desde afuera que el panel pide credenciales
                        (ver «Antes de exponerlo»)
  actualizar_tasas.php   baja las tasas de cambio reales y las guarda (cron, una
                        vez por día)
  estado.php             el estado en una pantalla: base, migraciones, tasas y respaldos
                        (termina con 1 si algo pide atención; ver «Estado del sistema»)
  anonimizar.php         anonimiza a un cliente por comando, o lo deshace (ver «Anonimizar un cliente»)
  purgar_anonimizados.php borra los datos originales de los clientes anonimizados cuyo plazo
                        para deshacer venció (cron, una vez por día; ver «Anonimizar un cliente»)
  recrear_con_datos_de_ejemplo.php   SOLO desarrollo: rearma la base y carga datos de ejemplo
views/                  plantillas PHP: una carpeta por sección o entidad (dashboard,
                        boletas, cobranza, flujo, pagos, notas, clientes, funnel, cohortes, tasas, auditoria) y en
                        ella una por pantalla, con el mismo nombre para lo mismo:
                        listado, alta, edicion y anulacion (boletas y pagos; los
                        clientes tienen listado, alta, ficha, anonimizar y rango; las notas, listado
                        y devolucion). Con partials
                        compartidos: _formulario_de_periodo.php (el formulario de tablero, funnel y cohortes), _campos_de_periodo.php (el período y el rango
                        Desde/Hasta de las cinco pantallas con filtro),
                        _avisos.php (los avisos de arriba de la pantalla),
                        _paginacion.php (Anterior/Siguiente con número de
                        página) y _paginacion_por_cursor.php (Más recientes/Más
                        antiguas, la de Auditoría),
                        _error.php (el aviso de error de los formularios),
                        _accion_confirmar.php (el pie de las pantallas de
                        confirmar anulación), _grafico_antiguedad_de_cartera.php y
                        _grafico_serie_mensual.php (los dos graficos de barras
                        que se repetian en dashboard, cobros, pagos y funnel),
                        _campo_cliente.php, _celdas_de_boleta.php y _celdas_de_pago.php (las celdas
                        que comparten el listado y la ficha del cliente) y la
                        función tarjeta_kpi() (el indicador simple de arriba de
                        una pantalla);
                        el funnel tiene además el suyo, funnel/_tabla_dimension.php
tests/
  Apoyo/                lo que comparten las pruebas: Comando (corre uno de bin/ en otro
                        proceso) y ServidorPhp (un php -S en un puerto libre)
  Unit/                 sin base de datos (calculo de estado, las reglas de pago y de
                        boleta, filtros, el escapado de las vistas, funciones de
                        vista, paginación, CSRF, router, headers de seguridad,
                        deteccion de HTTPS, el comprobador de acceso, y que este README nombre cada archivo
                        de src/, cada comando de bin/ y cada migración)
  Integration/           contra la base real, casi todos en una transaccion que
                        se deshace (un archivo por repositorio, migraciones,
                        auditoría, zona horaria, conexión persistente, que una
                        base solo migrada traiga el catálogo de países y monedas,
                        que el estado de una boleta en SQL coincida con el de
                        PHP, que las pantallas pesadas no traigan miles de filas
                        a PHP, que las consultas de clientes y del funnel usen
                        sus índices, que la app, el trigger y el tramo de edad
                        coincidan en quién es mayor de edad en cada país, que las
                        tasas de cambio se actualicen con sus reglas de seguridad
                        (y el comando que corre cron), que cada fila guarde la tasa
                        de su día y los totales la usen, que el respaldo con
                        pg_dump salga, se pueda leer y rote bien, y que los datos
                        de ejemplo del seed cumplan las reglas de la app)
  Http/                  la app levantada con php -S, recorrida por HTTP
phpstan.neon            configuracion del analisis estatico
```

## Modelo de datos

- `monedas` / `paises`: catálogo de referencia (código ISO, nombre, símbolo y
  `tasa_a_usd` — cuánto vale 1 unidad de esa moneda en USD, para consolidar
  reportes) y `decimales` (los de ISO 4217, migración `014`). La migración `005` carga el
  catálogo, y la `014` lo corrige (242 países y 155 monedas) con tasas de ejemplo, no el seed:
  una base de producción lo tiene apenas se migra (ver "Esquema de la base"). `bin/actualizar_tasas.php` las reemplaza por las reales
  y deja en `tasa_actualizada_en` y `tasa_fuente` desde cuándo y de dónde (`NULL` es
  una tasa de ejemplo; ver «Tasas de cambio»). Cada país trae también
  `mayoria_de_edad` (migración `010`, ver «Mayoría de edad»).
- `historial_de_tasas`: una fila cada vez que cambia la tasa, la fecha de cotización o la fuente de
  una moneda (migración `018`; la anota un trigger de `monedas`, ver «Historial de las tasas»).
- `clientes`: clientes ya convertidos (vía funnel o cartera preexistente), con
  perfil (`pais_codigo`, `ciudad`, `idioma`, `genero`, `rango_de_edad`) para la
  segmentación del dashboard y su moneda de facturación. Solo se admiten mayores de
  edad, con la edad de su país (18 casi siempre): el alta lo valida con un mensaje
  claro y la base lo exige con un trigger sobre el tramo (migración `021`, ver "Esquema
  de la base"). Que la persona no esté privada de libertad ni interdicta no es un
  dato que la app tenga, así que no se puede validar: el alta exige marcar una
  casilla que lo confirma (sin ella no hay cliente) y la entrada de auditoría del
  cliente deja asentado que se confirmó. Es una declaración de quien da el alta, no
  una verificación.
- `usuarios_funnel`: cada visitante que entra al funnel, con el mismo perfil y la
  fecha en que alcanzó cada etapa (`fecha_visita`, `fecha_registro`, `fecha_lead`,
  `fecha_conversion`) y el canal de adquisición. El perfil se genera una sola vez
  por persona y viaja a `clientes` si convierte.
- `boletas`: ingresos devengados al usuario final (monto, moneda, emisión,
  vencimiento, `anulada`) — no son facturas fiscales. Guarda `tasa_a_usd`, la tasa de
  su moneda al crearse (ver «La tasa de cada día»).
- `pagos`: cobros reales del usuario, opcionalmente ligados a una boleta
  (`boleta_id` puede ser `NULL` para anticipos/pagos sueltos) y con `anulada`. También
  guarda su `tasa_a_usd`.
  `pagos.metodo`, `clientes.genero` y `clientes.segmento` solo admiten las listas
  que ofrecen los formularios: la app las valida en el servidor y la base las
  restringe con `CHECK` (migración 004, `NOT VALID`: rigen para filas nuevas o
  modificadas y no revisan las que ya existían; el comentario de la migración
  explica cómo encontrarlas y validarlas).
- `usuarios_funnel`: cada etapa (`fecha_registro`, `fecha_lead`, `fecha_conversion`)
  solo existe si existe la anterior y ninguna es anterior a la etapa de antes ni a
  `fecha_visita`: sin eso, el funnel contaba tasas de lead a cliente mayores que 100 %
  y tiempos de conversión negativos. Es un `CHECK` `NOT VALID` (migración 013), igual
  que el anterior: no revisa las filas que ya existían.
- `notas_credito`: devoluciones. Al anular una boleta que ya tenía pagos, los
  pagos **no** se tocan (la plata entró de verdad y tiene que seguir en el
  historial de caja): se emite una nota de crédito por lo cobrado, que queda
  como devolución pendiente con el cliente. Los reportes de cobros restan estas
  notas para mostrar el neto, así anular una boleta cobrada no deja plata
  contando como ingreso sin respaldo. La nota se emite una sola vez y no se
  recalcula, así que una vez anulada la boleta sus pagos quedan congelados:
  anularlos o editarlos descuadraría la devolución, y la app lo rechaza con un
  409 (la regla simétrica de no poder cargar un pago nuevo contra una boleta
  anulada). Su `tasa_a_usd` es el promedio de la de los pagos que devuelve.
  `fecha_devolucion` (migración `012`) es `NULL` mientras la plata sigue pendiente de
  devolver y el día en que se devolvió cuando se registra desde la pantalla Notas de
  crédito: «pendiente» es `fecha_devolucion IS NULL`, sin un estado aparte que pueda
  contradecirse. Esa fecha no puede ser anterior a la nota (lo exige la base) ni
  futura (lo valida la app). Registrarla **no cambia los reportes de cobros**: siguen
  restando la nota el día en que se emitió, no el día en que se devolvió. Lo que falta
  devolver (Dashboard y Notas de crédito) se valúa a la tasa de hoy, como la cartera
  pendiente: es plata por pagar hoy en moneda extranjera. Las notas que ya existían al
  aplicar la migración quedan pendientes, porque la base no sabe si se devolvieron.
- `boletas_con_saldo` (vista): cada boleta con `pagado` (la suma de sus pagos no
  anulados), `saldo` y `primer_pago`. Es la única definición de "cuánto se pagó":
  la usan todas las consultas en vez de repetir la subconsulta.
- `auditoria`: un registro por cada alta/edición/anulación (cuándo, sobre qué
  entidad, el detalle de qué cambió y el usuario, que sin login es "Sistema"). Es
  de solo inserción — no se borra, y cada entrada se escribe en la misma
  transacción que el cambio que describe.
- `envios_formulario`: los tokens de un solo uso de los formularios de alta. El
  primer envío registra su token junto con el cambio; un reenvío del mismo
  formulario lo encuentra y recibe la misma redirección, sin crear nada. Se
  purgan a los 7 días.
- `usuarios_sistema` e `intentos_login`: lo que quedó del login que se retiró (ver `_Garbage/README.md`). Siguen en el esquema (la migración `001`), vacías y sin uso, salvo que `auditoria.usuario_id` apunta a `usuarios_sistema` (`NULL` en todo lo nuevo, porque nadie inicia sesión; las filas de antes de retirar el login conservan el suyo) y `HistorialDeAuditoria` la une para mostrar el nombre de esas filas. Se conservan, como todo lo de `_Garbage/`.
- `migraciones_aplicadas`: qué migraciones de `datos/estaticos/migraciones/` ya corrieron
  en esta base.

El estado de cada boleta (pagada / parcial / pendiente / vencida / **anulada**) se
calcula dinámicamente (`App\Dominio\EstadoBoleta`) a partir de sus pagos, la fecha de
vencimiento y si fue anulada — no se guarda en la base, así nunca queda
desincronizado. Una boleta o pago anulado es un **soft-delete**: la fila queda
(con su badge "Anulada" en los listados, para trazabilidad) pero se excluye de
todos los KPIs, gráficos y agregados (`AND NOT anulada` en cada consulta que suma
montos). Los KPIs y gráficos agregados suman `monto * tasa_a_usd` para consolidar
en USD, con la tasa que cada fila guardó al crearse (la cartera pendiente, con la de
hoy; ver «La tasa de cada día»); las tablas de detalle (boletas, pagos, ficha de
cliente) muestran el monto en su moneda original.

**Dinero.** La base guarda los montos como `NUMERIC(15, 3)`, exactos (tres decimales por las
monedas que los tienen; las demás llevan ceros a la derecha). En PHP viajan
como `float`, que arrastra ruido (`0.1 + 0.2` da `0.30000000000000004`), así que las
validaciones que comparan montos de una boleta o de un pago
(`ReglasDeBoleta::montoCubreLoYaCobrado` y `ReglasDePago::montoNoSuperaElSaldo`,
con su versión al editar un pago) los pasan a milésimas enteras con
`App\Dominio\Dinero::milesimas()` (`centavos()` quedó `@deprecated`: pierde el tercer decimal) y
comparan ahí, sin margen: un pago no puede pasarse del saldo ni por la unidad menor de su
moneda, y el monto de una boleta no puede quedar por debajo de lo ya cobrado.

El monto que llega de un formulario se lee con `Dinero::deTexto()` (a través de
`Peticion::monto()`): solo dígitos y punto decimal. `(float) "1.500,50"` da `1.5` sin
avisar, porque PHP corta en la primera coma, y un script que mandara el formato latino
creaba una boleta o un pago por una milésima parte. Con **tres decimales justos** tampoco se
lee, salvo en una moneda que tiene tres: `1.500` tiene la forma de un grupo de miles (el «mil
quinientos» de quien usa el punto de miles), y leerlo como `1.5` es el mismo error de mil veces;
`10.005` se rechaza por lo mismo. Con uno o dos decimales, o con cuatro o más, no hay
ambigüedad: se lee y se redondea al centavo (a la milésima en las monedas de tres decimales).
Lo que no es un monto vale 0 y el formulario vuelve con «monto válido»; el navegador
(`type="number"`, con `step` de la unidad menor de la moneda: `0.01`, `0.001` o `1`) siempre manda punto y a lo sumo los decimales de la moneda.

Otra cosa es la regla deliberada de que **un centavo o menos cuenta como cero**, para que
un residuo de redondeo no deje una boleta pendiente para siempre: una boleta con saldo de
0,01 o menos es `pagada` (`EstadoBoleta`, y en SQL `BoletaRepository::ESTADO_SQL`), no se
ofrece en el selector del formulario de pagos, la cartera por antigüedad no cuenta saldos
de 0,01 USD o menos, y anular una boleta con 0,01 o menos cobrado no emite nota de crédito.
Ese 0,01 está escrito en un solo lugar, `Dinero::UN_CENTAVO` (y `Dinero::cuentaComoCero()` para
compararlo): lo leen el PHP, las consultas SQL y las vistas.

Una **boleta** tiene que ser mayor que `0,01` (`ReglasDeBoleta`, al darla de alta y al editarla): con un centavo o menos
nacería pagada. En los pagos vale la regla general: el monto mínimo que acepta `ValidacionDeMontos::montoEnRango()` es la unidad menor de la moneda (un
centavo, o una milésima en las de tres decimales). El HTML de los cuatro formularios de monto
(alta y edición de boletas y de pagos) sale de `campo_monto()`, que le pone `min`, `max` y `step`
desde los decimales de la moneda (`MonedaRepository::decimales()`) y `ValidacionDeMontos::MONTO_MAXIMO`. En
el alta de una boleta la moneda depende del cliente que se elige en el mismo formulario, así que
ahí admite hasta milésimas. El navegador rechaza un monto fuera de rango antes de enviarlo, y el
servidor lo vuelve a validar con la moneda ya conocida.

## Notas de diseño

- **Atraso habitual** (flujo de caja): para cada cliente, el promedio de días que se atrasó en pagar
  sus boletas **ya saldadas** (vigentes y pagadas por completo, con el saldo en cero o a un centavo),
  contado desde el vencimiento hasta su **último** pago vigente. Un pago anticipado cuenta cero y no
  compensa los atrasos de otras boletas: no se espera cobrar antes de tiempo. Hacen falta **3 boletas
  pagadas** (`AtrasoHabitual::BOLETAS_MINIMAS_DE_HISTORIAL`); con menos, o sin ninguna, se
  espera el día del vencimiento. Una boleta anulada, una pagada a medias o una cuyo pago se anuló no
  cuentan: de su atraso no se sabe nada. El promedio es por boleta (no ponderado por monto) y se
  redondea al día. Cada boleta **por vencer** se espera el día de su vencimiento más ese atraso; la
  pantalla dice cuánto de lo que falta se movió así. Lo ya vencido va aparte en los dos supuestos.
  **La suma no cambia con el supuesto**, solo en qué mes cae cada boleta (lo prueba
  `FlujoDeCajaConAtrasoTest`). Con 120 mil boletas y 90 mil pagos la consulta tarda unos 205 ms
  (unos 105 ms con el supuesto del vencimiento).
- **Ingresos por canal** (funnel): la cohorte es la de las visitas del período (los mismos usuarios que
  cuenta «Conversión por canal», con el mismo orden) y el ingreso es lo que sus clientes **llevan cobrado
  hasta hoy**, no lo cobrado dentro del período: pagos vigentes menos notas de crédito, cada uno en USD a
  la tasa que guardó al crearse (la misma definición del LTV por cohorte de alta, en
  `LtvRepository::cobradoNetoPorClienteSql()`, para que dos pantallas no den cifras distintas del
  mismo cliente). **LTV por cliente** = cobrado entre los convertidos que tienen un cliente enlazado
  (`usuarios_funnel.cliente_id`); **Por visitante** = cobrado entre todos los visitantes, hayan comprado o
  no. Un convertido sin cliente enlazado cuenta como cliente en la conversión pero no tiene ingreso que
  atribuirle: la pantalla lo avisa y el LTV no lo cuenta. Los clientes que se cargaron directo (sin
  recorrido en el funnel) no están en ninguna cohorte y el panel dice cuántos son. El total del panel es
  la suma de las filas, y el LTV total es cobrado entre clientes enlazados, no el promedio de los
  promedios. Un cliente con solo notas (se le anuló el pago después de la nota) resta, como en el LTV
  por cohorte. Con 150 mil usuarios del funnel, 30 mil clientes y 90 mil pagos la consulta tarda unos
  180 ms.
- «Conversión por país» (funnel) nombra los 10 países con más visitantes y junta el resto en
  una fila «Otros (N países)», para que la tabla sume lo mismo que el resumen; a igual cantidad
  va primero el de nombre menor, así el corte no cambia entre una consulta y otra.
- Las vistas escapan todo con `e()` (`htmlspecialchars` con `ENT_QUOTES | ENT_SUBSTITUTE`).
  Revisar que no falte ninguno es buscar una salida `<?=` sin `e(`.
- Sin JavaScript ni librerías de gráficos externas: los mini-gráficos son SVG
  inline (barras con `<rect>` redondeado + `<title>` como tooltip nativo),
  pensado para funcionar sin build step ni conexión a internet. El tamaño lo
  sigue resolviendo el layout flexbox existente (el SVG no lleva `viewBox`, así
  que sus coordenadas son los píxeles reales de su caja, igual que un div).
- Sigue una paleta validada para accesibilidad (contraste y daltonismo): colores
  categóricos fijos para series (ingresos/cobros), rampa secuencial para las etapas
  del funnel y las cohortes, y colores de estado reservados para la antigüedad de cartera.
- Modo oscuro automático vía `prefers-color-scheme`.
- Paginación de 25 filas por página, con `LIMIT`/`OFFSET` en SQL, también en
  Boletas con filtro de estado. Boletas, pagos y clientes la arman con
  `Paginacion::consultar()`: cada repositorio dice las columnas, las tablas y los filtros,
  y la cuenta, la página acotada y el `LIMIT`/`OFFSET` salen de ahí. Auditoría es la excepción: pagina por cursor
  (`?antes=`/`?despues=` con el `creado_en` y el `id` de la fila donde quedó), porque
  es la única tabla que solo crece y `OFFSET` más `COUNT(*)` crecían en línea recta
  con ella. Con 2 millones de entradas la página del fondo pasó de 1,7 s a 2 ms, y
  la de cualquier profundidad tarda lo mismo que la primera (índice de la migración
  `008`). A cambio no hay «página 7 de 40» ni un total: se va hacia las más
  recientes o hacia las más antiguas. El estado (pagada/parcial/pendiente/vencida/anulada)
  no se guarda en la base: el que muestra cada fila lo calcula `App\Dominio\EstadoBoleta`
  a partir de los pagos aplicados, y para filtrar y paginar en la base la misma
  regla está escrita en SQL (`BoletaRepository::ESTADO_SQL`). Son dos copias de
  una regla, y `EstadoBoletaSqlTest` las compara con todos los bordes: cambiar una
  sin la otra rompe ese test. (Antes el filtro traía todo el rango a PHP: con unas
  120 mil boletas y el límite de memoria estándar de 128 MB, la pantalla salía en
  blanco con un 500.)
- Las pantallas pesadas calculan en SQL y no traen filas a PHP. La antigüedad de
  cartera se suma en la base y devuelve 4 filas; las cinco segmentaciones del
  Dashboard salen de una sola consulta que calcula una vez lo que facturó cada
  cliente; el LTV por cohorte suma pagos y notas una vez por cliente.
  `RendimientoAEscalaTest` vigila que no vuelvan a leer miles de boletas en PHP.
  Medido con 30 mil clientes, 120 mil boletas, 100 mil pagos y 150 mil visitantes
  del funnel (la base y el servidor en la misma máquina), el Dashboard pasó de
  1,7 s a 0,4 s y Cobros de 0,65 s a 0,19 s.
- La conexión a Postgres es persistente en la web (`DB_PERSISTENT`, ver
  «Configuración»): abrirla cuesta entre 10 y 20 ms, más que lo que tarda una
  pantalla liviana en todo lo demás. Si la conexión guardada murió (se reinició
  Postgres), `Database::conectar()` la reemplaza en la misma petición. En CLI
  (migraciones, seed, tests) nunca es persistente.
- Dos índices (migración 006) para cuando las tablas crecen: `usuarios_funnel(cliente_id)`,
  que usa la ficha de un cliente para buscar su recorrido, y `clientes(nombre, id)`,
  por el que ordenan el listado y el selector de los formularios. Con 30 mil
  clientes y 150 mil visitantes del funnel bajan la ficha de 24 a 0,08 ms y el
  listado de 32 a 0,2 ms (la página 600, de 37 a 9 ms); con los datos del seed no
  se nota. El buscador de texto (`ILIKE '%…%'`, con el `%` y el `_` que escriba la persona escapados: `App\Consulta\Busqueda`) queda sin índice a propósito:
  necesitaría `pg_trgm`, una extensión que pide permisos que la base de producción
  puede no darle a la app, y tarda unos 40 ms con 30 mil clientes. `IndicesTest`
  vigila que esas consultas sigan pudiendo usar su índice.
- Protección CSRF: `App\Http\Csrf` guarda un token fijo por sesión que cada
  `<form method="post">` incluye oculto, y el `Router` lo valida antes de
  despachar cualquier POST — si falta o no coincide, corta con 403 antes de
  que el controller toque nada.
- Cookie de sesión endurecida: `HttpOnly` (JS no puede leerla — igual no hay
  JS en la app) + `SameSite=Lax` (capa extra contra CSRF, sumada al token) +
  `Secure` cuando el request llega por HTTPS (`App\Nucleo\ConexionSegura::esHttps()`, que
  tambien mira `X-Forwarded-Proto` si hay un proxy adelante). En HTTP plano
  (dev local) `Secure` queda apagado a proposito, sino el browser descarta
  la cookie y se pierde el token CSRF.
- Headers de seguridad en cada respuesta (`App\Http\CabecerasDeSeguridad`):
  `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` y una
  `Content-Security-Policy` que bloquea JavaScript por completo
  (`script-src 'none'` — la app no usa JS en ningun lado) y permite estilos
  inline (`style-src 'unsafe-inline'`, que usan los graficos SVG). Con HTTPS
  se suma `Strict-Transport-Security`.
