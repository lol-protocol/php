# Efemérides

Dónde estaban el Sol, la Luna y los siete planetas (de Mercurio a Neptuno) en una fecha, en qué signo del zodiaco y en qué fase estaba la Luna. Para el sistema de astrología de genealogía: da los datos astronómicos de la fecha de una persona; no hace ninguna lectura.

> **Aviso.** La astrología no tiene respaldo científico: ningún astro influye en el carácter ni en el destino de una persona. Este proyecto calcula posiciones astronómicas. Las lecturas que la astrología les atribuye no están aquí.

- **Aproximado, con error de menos de 1°** entre 3000 a. C. y 3000 d. C. (la tabla de abajo da el error real, medido).
- **El calendario lo elige quien la usa, en cada fecha:** juliano o gregoriano, con conversión entre los dos.
- **La fecha no sale del navegador.** El cálculo en JavaScript corre en la máquina de quien lo abre, sin red y sin guardar nada, así que sirve también para personas vivas.
- JS y PHP, con **las mismas respuestas**: JS es la fuente de verdad, genera `datos/vectores.json` y el port a PHP lo repite.

## Contenido

| Archivo | Qué es |
|---|---|
| `index.html` | Página de demostración: fecha, calendario, hora opcional y zodiaco tropical o sideral. Ábrela en el navegador, sin servidor. |
| `js/efemerides.js` | El cálculo. Funciones puras: corren en el navegador y en Node. |
| `js/datos.js` | La copia de `datos/modelo.json` que carga el navegador. **Generado**, no editar a mano. |
| `datos/modelo.json` | Fuente de verdad: las tablas del JPL, los términos de la Luna y las constantes, con su procedencia. |
| `datos/vectores.json` | Respuestas de JS que el port a PHP tiene que repetir. **Generado.** |
| `datos/referencia-horizons.json` | Longitudes de JPL Horizons en 157 fechas: la referencia independiente de las pruebas. |
| `generar.js` | Genera `js/datos.js` y `datos/vectores.json` (`--comprobar` solo verifica). |
| `herramientas/horizontes.py` | Baja de Horizons la referencia (necesita red; solo cuando se quiera rehacer). |
| `php/src/Efemerides.php` | El port a PHP. |
| `php/pruebas/ejecutar.php` | Pruebas del port, sin dependencias. |
| `pruebas/efemerides.test.js` | Pruebas de JS. |

## Uso

### JavaScript

```js
const E = require('./js/efemerides.js');          // en el navegador: <script src="js/datos.js"> y <script src="js/efemerides.js">, y window.Efemerides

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
```

Otras funciones: `validarFecha`, `diaJuliano`, `fechaDeDiaJuliano`, `longitudes(jdUT)`, `posiciones(jdUT, sistema)`, `signoDeLongitud`, `faseLunar`, `deltaT`, `ayanamsa`. Las fechas que no existen en su calendario (el 29 de febrero de 1900 no existe en el gregoriano, sí en el juliano) y las que caen fuera del rango lanzan `RangeError`.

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

- **Planetas:** los *elementos keplerianos aproximados* del JPL de la NASA (E. M. Standish y J. G. Williams): la Tabla 1 entre 1800 y 2050, y la Tabla 2 (con sus términos extra para Júpiter a Neptuno) fuera de ese tramo. Se resuelve la ecuación de Kepler, se pasa a la eclíptica de J2000, se resta la Tierra (baricentro Tierra-Luna) y se suma la precesión para llegar a la longitud tropical de la fecha. Las tablas están en `datos/modelo.json`, copiadas del documento del JPL sin redondear.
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
| 1000 a. C. a 1000 d. C. (26) | 0,01 | 0,13 | 0,03 | 0,03 | 0,08 | 0,14 | 0,39 | 0,41 | 0,15 |
| 1000 a 1800 (10) | 0,01 | 0,01 | 0,02 | 0,02 | 0,04 | 0,06 | 0,31 | 0,26 | 0,08 |
| 1800 a 2050 (83) | 0,02 | 0,02 | 0,02 | 0,02 | 0,03 | 0,15 | 0,21 | 0,03 | 0,02 |
| después de 2050 (14) | 0,02 | 0,01 | 0,02 | 0,04 | 0,04 | 0,21 | 0,33 | 0,32 | 0,08 |

El peor caso de toda la muestra es la Luna antes de 1000 a. C. (0,61°); el de los planetas, Saturno y Urano (0,41°). Una prueba fija un tope por cuerpo y tramo, y otra exige que ninguno pase de 1°. **No se mide, y no está incluido en esa tabla:** el error de ΔT (ver abajo), porque la referencia se da en tiempo terrestre.

### Lo que hay que saber antes de fiarse de un signo

- **Sin hora, la Luna cambia de signo en un día de cada 2,3.** Se mueve unos 13° al día y un signo mide 30°. Por eso `posicionesDeUnaFecha` sin `hora` devuelve el mediodía y los dos signos posibles; guardar uno solo sería inventar un dato. Con hora y huso, un solo signo.
- **El día local no es el día UT.** El día de una persona empieza y acaba según su huso: sin `zona`, se toma UT. La hora «oficial» antes de 1884 era la solar local de cada ciudad, no la de un huso.
- **Cerca de un cambio de signo, 0,05° son un par de horas** (el Sol) **o unos minutos** (la Luna). Los días de «cúspide» no son fiables sin hora.
- **ΔT crece con los siglos.** La parábola de Morrison y Stephenson sirve para fechas antiguas, pero la rotación de la Tierra en la antigüedad no se conoce mejor que a minutos u horas; la Luna, que recorre 0,5° por hora, hereda esa incertidumbre. **Antes de unos 1000 a. C. el signo de la Luna puede equivocarse por esto, por encima de lo que dice la tabla.** Los planetas lentos casi no se ven afectados.
- **Los calendarios son una decisión de la fuente.** El gregoriano empezó el 15 de octubre de 1582 en los países católicos, y en otros mucho después (Inglaterra y sus colonias en 1752, Suecia en 1753, Rusia en 1918, Grecia en 1923). Un acta anterior a la reforma de su país está casi siempre en juliano. Aquí se elige a mano; el proyecto no adivina nada. Aplicar el gregoriano antes de 1582 es válido (así lo hacen los astrónomos), y la página lo avisa.
- **Saltos entre las tablas del JPL** (1800 y 2050): hasta 0,6° en los planetas lentos al cruzar el límite. Es el costo de usar la tabla mejor para cada tramo; una prueba lo acota.
- **No hay aberración, nutación ni tiempo de luz** (menos de 0,01° juntos, para los signos no cuenta).
- **Fuera de 3000 a. C. a 3000 d. C. no hay datos:** las funciones lanzan en vez de devolver un número sin garantía. El primer año admitido es el 3001 a. C. (año astronómico −3000) y el último, el 3000 d. C., enteros y en los dos calendarios, con cualquier hora y huso.

## Pruebas

Desde esta carpeta:

```
node --test 'pruebas/*.test.js'
node generar.js --comprobar
php php/pruebas/ejecutar.php
```

La CI corre las tres (JS en Node 22; PHP en 8.1, 8.3 y 8.4). Cubren: los ejemplos del libro de Meeus para el día juliano, la reforma de 1582, que fecha → día → fecha sea la identidad en todo el rango, los años bisiestos de cada calendario, el año 0, equinoccios y solsticios de 2000, la luna nueva y llena de enero de 2000 y un eclipse total de Sol (1999-08-11), los límites de cada signo y de cada fase, la exactitud contra Horizons, y que PHP dé lo mismo que JS en los vectores. Los controles negativos (quitar la precesión, cruzar los calendarios, estropear un elemento o el factor de excentricidad de la Luna) hacen fallar entre una y ocho pruebas de JS; los de PHP, las comprobaciones contra los vectores.

`generar.js` falla con código 2 ante un argumento que no conoce, en vez de escribir los archivos sin avisar.

Para rehacer la referencia de Horizons (necesita red): `python3 -I herramientas/horizontes.py`. Da las mismas 157 fechas, porque salen de una semilla fija.

La revisión de la página en navegador (que calcule, que no haga ninguna petición, el aviso de calendario, los mensajes de error, y el auditor axe-core en los dos temas y a 320 px sin violaciones ni desborde) se hizo a mano con Chromium: **no está en la CI.**

## Decisiones

- **Aproximado, no exacto.** Se pidió ±1°; un cálculo de precisión de segundos de arco necesitaría las series completas (VSOP87, ELP/MPP02), que pesan cientos de kilobytes y no cambian el signo en casi ningún caso. Hace falta saber a qué hora nació una persona antes de que importe la diferencia.
- **Sin dependencias**, y los datos fuera del código: cambiar una tabla es cambiar `datos/modelo.json` y correr `node generar.js`.
- **Una sola fuente de verdad:** JS genera los vectores y PHP los repite, como `signos-zodiacales/` (allí, Python). Una prueba separada compara a PHP con Horizons, sin pasar por JS, para que un error de JS no se cuele en los dos.
- **Todo en español.** La página y los nombres de los astros están en español; los nombres en los 30 idiomas de `signos-zodiacales/` no están todavía.
- **Los ids de los signos** son los de `signos-zodiacales/` (`aries`, `tauro`, `geminis`…, sin tildes); una prueba comprueba que el orden coincida si esa carpeta está al lado.
- **Solo una fecha y su día.** No guarda nada ni identifica a nadie.
