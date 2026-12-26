# Efemérides

Dónde estaban el Sol, la Luna y los siete planetas (de Mercurio a Neptuno) en una fecha, en qué signo del zodiaco y en qué fase estaba la Luna. Para el sistema de astrología de genealogía: da los datos astronómicos de la fecha de una persona; no hace ninguna lectura.

> **Aviso.** La astrología no tiene respaldo científico: ningún astro influye en el carácter ni en el destino de una persona. Este proyecto calcula posiciones astronómicas. Las lecturas que la astrología les atribuye no están aquí.

- **Aproximado, con error de menos de 1°** entre 3000 a. C. y 3000 d. C. (la tabla de abajo da el error real, medido).
- **El calendario lo elige quien la usa, en cada fecha:** juliano o gregoriano, con conversión entre los dos, y con la opción de «el año empezaba el 25 de marzo» (estilo antiguo) para los documentos ingleses de antes de 1752.
- **Avisa cuando un signo es dudoso:** si un astro está más cerca del límite de su signo que la incertidumbre del cálculo, lo marca (`dudoso`) y dice qué signo hay al otro lado.
- **Dice qué hay alrededor de la fecha:** qué planetas retroceden (retrógrados), las lunas nuevas y llenas más cercanas, los eclipses de Sol y de Luna más cercanos (en algún lugar del mundo, no desde dónde se vieron), los solsticios y equinoccios del año y los ángulos entre astros, solo como geometría.
- **Salida y puesta del Sol**, si se escriben las coordenadas del lugar. Solo en JavaScript: el lugar tampoco sale del navegador.
- **Enlaza con [`astros-3d/`](../astros-3d/README.md).** El nombre de cada astro abre su ficha en 3D en otra pestaña. De esa carpeta salen también los **nombres en 30 idiomas** del selector «Nombres en» (Wikidata, CC0; ninguna persona nativa los ha revisado); si no está al lado, el selector no aparece y los nombres quedan en español. El enlace no lleva la fecha, y es relativo: las dos carpetas van una al lado de la otra, en el disco y en el servidor.
- **La fecha no sale del navegador.** El cálculo en JavaScript corre en la máquina de quien lo abre, sin red y sin guardar nada, así que sirve también para personas vivas.
- JS y PHP, con **las mismas respuestas** (menos `salidaYPuesta`, que solo está en JS): JS es la fuente de verdad, genera `datos/generado/vectores.json` y el port a PHP lo repite.

## Manifiesto: qué es cada archivo

La lista de archivos, con lo que hace cada uno, sus líneas, su lenguaje y versión, su calidad (0 a 100) y sus marcas, está en [`manifiesto.tsv`](manifiesto.tsv) (una fila por archivo, columnas separadas por tabuladores: se abre en cualquier hoja de cálculo). Lo escribe la herramienta común del repositorio, `.github/scripts/manifiesto.py`: `python3 .github/scripts/manifiesto.py efemerides` (desde la raíz) lo actualiza conservando las descripciones, y con `--comprobar` dice si quedó viejo. Qué mide y cómo se calcula la calidad: `.github/scripts/manifiesto/calidad.py`. No está en la CI.

Por dónde empezar (cada carpeta tiene una sola clase de cosas: datos fijos, datos generados, código, herramientas y pruebas):

```
efemerides/
├── index.html, css/pagina.css   la página de demostración (solo marcado y estilos)
├── datos/
│   ├── estatico/                lo que se edita o se captura: modelo.json (la fuente de verdad), adopcion-gregoriano.json, referencia-horizons.json,
│   │                            referencia-sucesos.json, referencia-salidas.json y referencia-eclipses.json
│   └── generado/                lo que escribe herramientas/generar.js: modelo.js y adopcion.js (las copias para el navegador) y vectores.json
├── js/
│   ├── efemerides.js            la fachada del cálculo (el objeto Efemerides)
│   ├── nucleo/                  el cálculo, un módulo por tema: constantes, calendario, tiempo, planetas, luna, zodiaco,
│   │                            estilo-antiguo, posiciones, posiciones-de-una-fecha, movimiento, lunas-cercanas, estaciones,
│   │                            busqueda, angulos, eclipses y salida-puesta
│   ├── pagina.js, pagina/       la lógica de la página sin DOM (leer, validar, calcular, redactar)
│   └── interfaz.js, interfaz/   lo único que toca el DOM
├── php/src/                     el port a PHP: Efemerides.php (fachada) y Nucleo/ (una clase por módulo de js/nucleo/)
├── php/pruebas/                 las pruebas del port: ejecutar.php, ayudas.php y casos/
├── despliegue/                  desplegar-vps.sh: publica esta página y astros-3d/ por SSH (simula sin --aplicar)
├── herramientas/                generar.js (con generar/), horizontes.py, sucesos-horizons.py,
│                                salidas-horizons.py (con consulta_horizons.py), eclipses-nasa.py y tablas-jpl.py
└── pruebas/                     js/ (node --test), navegador/ (Chromium) y herramientas/ (Python)
```

- `js/efemerides.js` junta lo que calcula cada módulo de `js/nucleo/`; `php/src/Efemerides.php` es su port, con una clase de `php/src/Nucleo/` por cada módulo.
- `js/pagina.js` junta `js/pagina/`: la lógica de la página (leer, validar, calcular, redactar), sin tocar el DOM; `index.html` y `js/interfaz.js` solo pintan lo que sale de ahí. Se carga con una etiqueta `<script>` por archivo porque la página se abre desde el disco, sin servidor ni empaquetador.
- `datos/estatico/modelo.json`: las tablas, constantes e incertidumbres que usa (la fuente de verdad); `datos/generado/modelo.js` y `datos/generado/vectores.json` se **generan** de él.
- `datos/estatico/adopcion-gregoriano.json`: desde cuándo rige el gregoriano en cada lugar, para la tabla de la página (`js/pagina/adopcion.js` la ordena y redacta). Las fechas salen de dos artículos de Wikipedia (CC BY-SA 4.0), en las revisiones que cita el archivo; la de la América española es la que ordenó la pragmática de 1583 (ver `fuentes` en el archivo). De Brasil y de cada país hispanoamericano por separado no se encontró una fecha comprobable. Una prueba comprueba que entre el último día juliano y el primero gregoriano no se pierda ni se repita ningún día (salvo en Alaska, donde cambió a la vez la línea de fecha).
- `herramientas/`: `horizontes.py` rehace la referencia de JPL Horizons y `tablas-jpl.py` saca las tablas del JPL (ver «Pruebas»); lo que comparten los tres programas que consultan Horizons está en `consulta_horizons.py`; como se corren con `python3 -I`, cada uno añade su carpeta a `sys.path` para importarlo.

## Uso

### JavaScript

```js
const E = require('./js/efemerides.js');          // en el navegador: los <script> de index.html, y window.Efemerides

// Con hora y huso (el instante exacto):
const p = E.posicionesDeUnaFecha(1987, 1, 27, 'gregoriano', { hora: 14.5, zona: -5 });
p.cuerpos.sol;     // { longitud: 307.0…, signo: 'acuario', grado: 7.0… }
p.luna;            // { fase: 'menguante', elongacion: …, iluminacion: 0.06… }
p.preciso;         // true
p.signos.luna;     // ['capricornio']

// Sin hora (solo la fecha): se devuelve el mediodía y los signos posibles ese día.
E.posicionesDeUnaFecha(1066, 10, 14, 'juliano').signos.luna;   // ['cancer', 'leo']  (la Luna cambió de signo ese día)

// El otro calendario:
E.convertirFecha(1582, 10, 15, 'gregoriano', 'juliano');       // { anio: 1582, mes: 10, dia: 5 }

// «a. C.» → año astronómico (el 1 a. C. es el año 0):
E.anioAstronomico(44, 'aC');                                    // -43

// Cada cuerpo dice qué tan cerca está del límite de su signo y si el signo es dudoso:
p.cuerpos.sol;     // { …, margen_grados: 7.3, signo_vecino: 'capricornio', incertidumbre_grados: 0.03, dudoso: false }

// Año de «estilo antiguo» (empezaba el 25 de marzo): el 1 de febrero de «1731» es el de 1732 para el calendario de hoy.
E.posicionesDeUnaFecha(1731, 2, 1, 'juliano', { anioDesdeMarzo: true }).fecha_calculada;  // { anio: 1732, mes: 2, dia: 1, calendario: 'juliano' }
E.dobleFecha(1731, 2, 1);                                       // '1731/32'  (null si la fecha no lleva doble fecha)
```

Lo que rodea a la fecha se pide con un día juliano en UT (`p.jd`) o con un año:

```js
const jd = E.diaJuliano(2024, 8, 15.5, 'gregoriano');           // el mediodía UT
E.movimientos(jd).mercurio;                                     // { velocidad: -0.7…, estado: 'retrogrado' }  (o 'directo' o 'estacionario')
E.lunasCercanas(jd).llena.siguiente;                            // { jd: 2460542.2…, margen_horas: 0.13… }
E.eclipsesCercanos(jd).sol.anterior;                            // { astro: 'sol', clase: 'total', jd: 2460409.2…, gamma: 0.34…, magnitud: null, … }
E.estacionesDelAnio(2024, 'gregoriano')[0];                     // { id: 'equinoccio_marzo', jd: 2460389.6…, margen_horas: 0.75… }
E.angulosEntreAstros(E.longitudes(jd), 5)[0];                   // { astros: ['sol', 'luna'], angulo: 'trigono', separacion: 123.6…, diferencia: 3.6… }

// Salida y puesta del Sol en el día que empieza en ese día juliano (UT): latitud norte y longitud este, positivas. Solo en JS.
E.salidaYPuesta(E.diaJuliano(2024, 3, 20, 'gregoriano') + 5 / 24, 0, -75);   // { salida: 2460389.96…, puesta: 2460390.46…, estado: 'normal' }
```

Otras funciones: `validarFecha`, `diaJuliano`, `fechaDeDiaJuliano`, `longitudes(jdUT)`, `posiciones(jdUT, sistema)`, `signoDeLongitud(longitud, sistema, jdUT)`, `faseLunar`, `deltaT`, `ayanamsa`, `incertidumbre(cuerpo, jd)`, `margenDeSigno(longitud)`, `anioDeEstiloAntiguo(anio, mes, dia)` y `dobleFecha(anio, mes, dia)`. Las fechas que no existen en su calendario (el 29 de febrero de 1900 no existe en el gregoriano, sí en el juliano) y las que caen fuera del rango lanzan `RangeError`. **Con el zodiaco sideral, `signoDeLongitud` exige `jdUT`** (la ayanamsa crece unos 50″ al año: sin la fecha daría un signo equivocado sin avisar) y lanza `TypeError` si falta; en PHP, `InvalidArgumentException`. `anioDesdeMarzo` solo vale con el calendario juliano. Las funciones de bajo nivel (`diaJuliano`, `fechaDeDiaJuliano`, `deltaT`, `ayanamsa`, `faseLunar`, `margenDeSigno`, `incertidumbre`) lanzan `TypeError` ante algo que no es un número finito (o un entero, en el año y el mes) en vez de devolver `NaN`.

### PHP

```php
require 'php/src/Efemerides.php';
use Efemerides\Efemerides;

$p = Efemerides::posicionesDeUnaFecha(1987, 1, 27, 'gregoriano', ['hora' => 14.5, 'zona' => -5]);
$p['cuerpos']['sol']['signo'];   // 'acuario'
```

Mismas funciones y mismos nombres; las entradas no válidas lanzan `InvalidArgumentException`. PHP 8.1 o más, sin dependencias.

## Privacidad: viva o fallecida

Las personas vivas son datos personales: **la fecha de nacimiento de una persona viva se calcula en JavaScript, en su navegador, y no se manda a ningún servidor.** El port a PHP existe para el lado del servidor (fechas de personas fallecidas, o datos que ya están en la casa); no lo uses para recibir fechas de nacimiento de personas vivas. La página de demostración no hace ninguna petición ni guarda nada (comprobado en Chromium: cero peticiones de red).

## Cómo se calcula

- **Planetas:** los *elementos keplerianos aproximados* del JPL de la NASA (E. M. Standish y J. G. Williams): la Tabla 1 entre 1800 y 2050, y la Tabla 2 (con sus términos extra para Júpiter a Neptuno) fuera de ese tramo. Se resuelve la ecuación de Kepler, se pasa a la eclíptica de J2000, se resta la Tierra (baricentro Tierra-Luna) y se suma la precesión para llegar a la longitud tropical de la fecha. Las tablas están en `datos/estatico/modelo.json`, copiadas del documento del JPL sin redondear.
- **Sol:** el opuesto de la posición de la Tierra, con el mismo método.
- **Luna:** los 32 términos mayores de la serie de Meeus (*Astronomical Algorithms*, cap. 47), los mismos que ya usa `signos-zodiacales/`.
- **Tiempo:** la fecha se toma en tiempo universal (UT); se pasa a tiempo terrestre con ΔT, la parábola de largo plazo de Morrison y Stephenson (−20 + 32·t² segundos, t en siglos desde 1820).
- **Calendarios:** día juliano (Meeus, cap. 7) con el calendario como parámetro obligatorio: no hay una elección por omisión que pueda ser la equivocada. El año es el astronómico (con año 0).
- **Zodiaco:** tropical por omisión (el signo cambia en los equinoccios y solsticios); sideral con la ayanamsa de Lahiri, la misma de `signos-zodiacales/`. Los 12 signos, en el mismo orden y con los mismos ids.
- **Fase de la Luna:** por la elongación (la diferencia de longitud entre la Luna y el Sol), en ocho fases de 45°, y la fracción iluminada como (1 − cos elongación)/2.

## Qué tan exacto es

Se midió contra **JPL Horizons** (la efeméride de referencia del JPL, que este proyecto no usa para calcular): la longitud geocéntrica de cada cuerpo en 157 fechas entre 3000 a. C. y 3000 d. C., más de la mitad entre 1800 y 2050. Error máximo medido, en grados:

| Tramo | Sol | Luna | Mercurio | Venus | Marte | Júpiter | Saturno | Urano | Neptuno |
|---|---|---|---|---|---|---|---|---|---|
| antes de 1000 a. C. (24 fechas) | 0,06 | **0,61** | 0,08 | 0,07 | 0,08 | 0,18 | 0,41 | 0,31 | 0,10 |
| 1000 a. C. a 1000 d. C. (26) | 0,01 | 0,13 | 0,02 | 0,03 | 0,08 | 0,14 | 0,38 | 0,41 | 0,15 |
| 1000 a 1800 (10) | 0,01 | 0,01 | 0,02 | 0,02 | 0,04 | 0,06 | 0,31 | 0,26 | 0,08 |
| 1800 a 2050 (83) | 0,02 | 0,02 | 0,02 | 0,02 | 0,02 | 0,14 | 0,21 | 0,03 | 0,02 |
| después de 2050 (14) | 0,02 | 0,01 | 0,02 | 0,04 | 0,04 | 0,21 | 0,33 | 0,32 | 0,08 |

El peor caso de toda la muestra es la Luna antes de 1000 a. C. (0,61°); el de los planetas, Saturno y Urano (0,41°). Una prueba fija un tope por cuerpo y tramo, y otra exige que ninguno pase de 1°. Esa tabla es el error **del modelo solo**, con la referencia en tiempo terrestre (TT). El error **de punta a punta**, desde el tiempo universal (UT) que se escribe en una fecha, incluye además a ΔT: se midió pidiendo a Horizons las mismas fechas en UT, y el máximo de cada tramo, con holgura, es la **incertidumbre declarada** que usa el código (`incertidumbre_grados` en `datos/estatico/modelo.json`, función `incertidumbre`):

| Hasta el año | Sol | Luna | Mercurio | Venus | Marte | Júpiter | Saturno | Urano | Neptuno |
|---|---|---|---|---|---|---|---|---|---|
| −1000 | 0,09 | **0,91** | 0,13 | 0,11 | 0,11 | 0,23 | 0,52 | 0,39 | 0,13 |
| 1800 | 0,03 | 0,21 | 0,04 | 0,05 | 0,10 | 0,17 | 0,49 | 0,52 | 0,20 |
| 2050 | 0,03 | 0,03 | 0,03 | 0,03 | 0,04 | 0,19 | 0,26 | 0,05 | 0,03 |
| después | 0,07 | 0,73 | 0,09 | 0,09 | 0,07 | 0,27 | 0,41 | 0,40 | 0,11 |

Una prueba exige que, en las 157 fechas, cada cuerpo quede dentro de su incertidumbre (en JS y en PHP), y otra, que la incertidumbre declarada no sea más de 2,5 veces lo medido más 0,03° (que no se «infle» para pasar). **Después de 2050 la Luna llega a 0,58° medidos** porque la parábola de ΔT se aleja de la que usa Horizons; antes de 1000 a. C. el error de ΔT es incierto de verdad (ver abajo). **ΔT: se probó la fórmula de Espenak y Meeus por tramos y se descartó:** de 1000 a 1800 daba 0,17° de error en la Luna contra 0,08° de la parábola, o sea, no mejoraba contra Horizons; se dejó la parábola.

Los sucesos se midieron aparte, contra las fechas que salen de las longitudes de Horizons en cuatro épocas (469 a. C., 1174, 1722 y 2024; `datos/estatico/referencia-sucesos.json`):

| Suceso | Cuántos | Error máximo |
|---|---|---|
| Cambio de sentido de un planeta | 140 | 0,43 días (Urano) |
| Luna nueva o llena | 99 | 0,02 h en 2024; 0,21 h en 469 a. C. |
| Solsticio o equinoccio | 16 | 0,31 h |
| Salida o puesta del Sol (7 lugares y 6 días, de 45 a. C. a 2024; `referencia-salidas.json`) | 68 | 0,1 minutos |

Por eso un planeta que cambia de sentido en un día o menos sale como `estacionario` («casi detenido»), y cada luna y cada estación traen `margen_horas`, que sale de la incertidumbre declarada. Una prueba exige que los sucesos de Horizons caigan dentro.

### Lo que hay que saber antes de fiarse de un signo

- **Sin hora, la Luna cambia de signo en un día de cada 2,3.** Se mueve unos 13° al día y un signo mide 30°. Por eso `posicionesDeUnaFecha` sin `hora` devuelve el mediodía y los dos signos posibles; guardar uno solo sería inventar un dato. Con hora y huso, un solo signo.
- **El día local no es el día UT.** El día de una persona empieza y acaba según su huso: sin `zona`, se toma UT. La hora «oficial» antes de 1884 era la solar local de cada ciudad, no la de un huso.
- **Cerca de un cambio de signo, 0,05° son un par de horas** (el Sol) **o unos minutos** (la Luna). Por eso cada cuerpo trae `margen_grados` (cuánto le falta al límite más cercano), `signo_vecino` y `dudoso` (verdadero si ese margen es menor que su incertidumbre): la página los muestra con un «⚠» y texto, no solo con color.
- **Un planeta puede pasar dos veces por el mismo límite en un día.** Con el movimiento retrógrado en la cúspide, empieza y termina el día en el mismo signo y estuvo en el otro entre medias (Mercurio, el 4 de enero de 1970). Los `signos` posibles de un día **se miran cada hora** (25 puntos), no solo al principio y al final. Un barrido de 73.000 días (1900–2100) había encontrado un solo caso así con el método antiguo; con el cálculo cada hora desaparece, pero un cruce y retroceso en menos de una hora podría pasar de largo.
- **El año de «estilo antiguo».** En Inglaterra y sus colonias hasta 1751 (en Escocia, hasta 1599; la última doble fecha fue la del 24 de marzo de 1751, «1750/51») el año empezaba el 25 de marzo: de enero al 24 de marzo se escribía el año anterior, y se anotaba «doble fecha» (1731/32). La opción `anioDesdeMarzo` (la casilla de la página) calcula esa fecha para el año siguiente. **No es automática:** el proyecto no sabe en qué lugar se escribió la fecha, así que la persona decide. La página solo ofrece la casilla con el calendario juliano, de enero al 24 de marzo y entre los años 1 y 1750; un febrero juliano de 1900 (Rusia, Grecia) no lleva doble fecha. Las funciones `anioDeEstiloAntiguo` y `dobleFecha` piden año desde 1 (lanzan `RangeError` antes).
- **ΔT crece con los siglos.** La parábola de Morrison y Stephenson sirve para fechas antiguas, pero la rotación de la Tierra en la antigüedad no se conoce mejor que a minutos u horas; la Luna, que recorre 0,5° por hora, hereda esa incertidumbre. **Antes de unos 1000 a. C. el signo de la Luna puede equivocarse por esto, por encima de lo que dice la tabla.** Los planetas lentos casi no se ven afectados.
- **Los calendarios son una decisión de la fuente.** El gregoriano empezó el 15 de octubre de 1582 en los países católicos, y en otros mucho después (Inglaterra y sus colonias en 1752, Suecia en 1753, Rusia en 1918, Grecia en 1923). Un acta anterior a la reforma de su país está casi siempre en juliano. Aquí se elige a mano; el proyecto no adivina nada. Aplicar el gregoriano antes de 1582 es válido (así lo hacen los astrónomos), y la página lo avisa.
- **Saltos entre las tablas del JPL** (1800 y 2050): hasta 0,6° en los planetas lentos al cruzar el límite. Es el costo de usar la tabla mejor para cada tramo; una prueba lo acota.
- **No hay aberración, nutación ni tiempo de luz** (menos de 0,01° juntos, para los signos no cuenta).
- **Un año juliano puede tener tres o cinco solsticios y equinoccios.** Ese calendario se atrasa respecto al Sol y, muy de vez en cuando, un solsticio pasa de diciembre a enero (53 años de los 6001). `estacionesDelAnio` devuelve los que haya.
- **La salida y la puesta del Sol son para un horizonte llano a nivel del mar**, con una refracción media (el centro del Sol a −0,833°). Las montañas, la altura y el tiempo que haga las mueven unos minutos, y más cerca de los polos. Cerca de ellos puede no haber salida o puesta: `estado` dice si es día o noche polar. La hora sale con la diferencia con UT que se escribe; si no cuadra con la longitud, la página avisa.
- **Los ángulos se miden sobre la eclíptica** (la diferencia de longitudes), no por el cielo: no cuentan la latitud, que en la Luna llega a 5°. Una pareja sale si está a 5° o menos de 0°, 60°, 90°, 120° o 180°; el segundo argumento cambia esa tolerancia.
- **Fuera de 3000 a. C. a 3000 d. C. no hay datos:** las funciones lanzan en vez de devolver un número sin garantía. El primer año admitido es el 3001 a. C. (año astronómico −3000) y el último, el 3000 d. C., enteros y en los dos calendarios, con cualquier hora y huso.

## Pruebas

Desde esta carpeta:

```
node --test 'pruebas/js/*.test.js'
node herramientas/generar.js --comprobar
python3 -I -m unittest discover -s pruebas/herramientas -p 'test_*.py'
php php/pruebas/ejecutar.php
cd php && phpstan analyse            # nivel 8, ver php/phpstan.neon.dist
NODE_PATH=$(npm root -g) node pruebas/navegador/pagina.js   # Playwright y axe-core; Chromium
```

La CI corre todo: JS en Node 22, el script de las tablas, la página en Chromium, y PHP en 8.1, 8.3 y 8.4 con PHPStan 2.1. PHPStan pasa sin errores hasta el nivel 8 sobre `php/src` y `php/pruebas`; el nivel 9 da unos 240 avisos por leer el modelo de un JSON, y subirlo pide declarar esa forma. Las pruebas cubren: los ejemplos del libro de Meeus para el día juliano, la reforma de 1582, que fecha → día → fecha sea la identidad en todo el rango, los años bisiestos de cada calendario, el año 0, equinoccios y solsticios de 2000, la luna nueva y llena de enero de 2000 y un eclipse total de Sol (1999-08-11), los eclipses contra los catálogos de la NASA, los límites de cada signo y de cada fase, la exactitud contra Horizons (del modelo solo y de punta a punta), el cruce con retroceso de Mercurio, el margen de cúspide, el estilo antiguo, la lógica de la página (`pruebas/js/pagina-fecha.test.js` y `pruebas/js/pagina-calcular.test.js`), y que PHP dé lo mismo que JS en los vectores. Los controles negativos (quitar la precesión, cruzar los calendarios, estropear un elemento, la incertidumbre de un cuerpo, el muestreo cada hora o la guarda del zodiaco sideral) hacen fallar entre una y ocho pruebas; los de PHP, las comprobaciones contra los vectores.

`herramientas/generar.js` falla con código 2 ante un argumento que no conoce, en vez de escribir los archivos sin avisar.

**Rehacer lo que viene de fuera** (necesita red; lo corre una persona, no la CI):

- `python3 -I herramientas/horizontes.py` rehace la referencia de Horizons (`datos/estatico/referencia-horizons.json`): las mismas 157 fechas (salen de una semilla fija), leídas como TT y como UT.
- `python3 -I herramientas/sucesos-horizons.py` rehace `datos/estatico/referencia-sucesos.json` (cambios de sentido, lunas y estaciones).
- `python3 -I herramientas/salidas-horizons.py` rehace `datos/estatico/referencia-salidas.json` (la salida y la puesta del Sol en lugares de coordenadas redondas).
- `python3 -I herramientas/eclipses-nasa.py` rehace `datos/estatico/referencia-eclipses.json` (los eclipses de cinco siglos de los catálogos de la NASA).
- `python3 -I herramientas/tablas-jpl.py [--comprobar]` saca las Tablas 1, 2a y 2b de la página del JPL y reescribe `tabla1` y `tabla2` de `datos/estatico/modelo.json` sin tocar lo demás; con `--comprobar` solo dice si coinciden (sale con 1 si no). Después, `node herramientas/generar.js`. La CI lo prueba sin red, con una página armada desde el propio modelo (`pruebas/herramientas/test_tablas_jpl.py`).

La página (`index.html`) se prueba en Chromium con Playwright y axe-core (`pruebas/navegador/pagina.js`, con un escenario por archivo en `escenarios/`): que calcule, que aparezca la casilla del estilo antiguo solo cuando toca, los avisos de cúspide, los mensajes de error, que no haga ninguna petición ni guarde nada (ni `localStorage`, ni cookies), que la consola quede limpia, y cero violaciones de axe-core en claro y oscuro, a 1200 y a 320 px, sin desborde.

## Eclipses

`eclipsesCercanos(jd)` da el eclipse de Sol y el de Luna anteriores y siguientes, con el método del capítulo 54 de *Astronomical Algorithms* de Meeus (en JS y en PHP). Cada uno trae la clase (Sol: total, anular, híbrido o parcial; Luna: total, parcial o penumbral), el instante del máximo, `gamma` y la magnitud (en los de Sol, solo si es parcial). **No dice desde dónde se vio.**

Contra los catálogos de la NASA (*Eclipse predictions by Fred Espenak, NASA's GSFC*), los 2389 eclipses de cinco siglos (-999 a -900, 1 a 100, 1001 a 1100, 2001 a 2100 y 2901 a 3000): faltan 2, penumbrales que apenas rozan; 7 salen de otra clase, todos al límite entre dos; el máximo en tiempo terrestre difiere menos de 4 minutos y `gamma`, menos de 0,01. En tiempo universal pesa además ΔT: hasta unos 11 minutos hacia el año 1000. `margen_horas` crece con la distancia a hoy.

## Decisiones

- **Aproximado, no exacto.** Se pidió ±1°; un cálculo de precisión de segundos de arco necesitaría las series completas (VSOP87, ELP/MPP02), que pesan cientos de kilobytes y no cambian el signo en casi ningún caso. Hace falta saber a qué hora nació una persona antes de que importe la diferencia.
- **Sin dependencias**, y los datos fuera del código: cambiar una tabla es cambiar `datos/estatico/modelo.json` y correr `node herramientas/generar.js`.
- **Una sola fuente de verdad:** JS genera los vectores y PHP los repite, como `signos-zodiacales/` (allí, Python). Una prueba separada compara a PHP con Horizons, sin pasar por JS, para que un error de JS no se cuele en los dos.
- **La página está en español; los nombres de los astros, en 30 idiomas.** Son los de `astros-3d/`, sin copiarlos aquí. El idioma elegido no se recuerda, porque la página no guarda nada.
- **Los ids de los signos** son los de `signos-zodiacales/` (`aries`, `tauro`, `geminis`…, sin tildes); una prueba comprueba que el orden coincida si esa carpeta está al lado.
- **Solo una fecha y su día.** No guarda nada ni identifica a nadie.
