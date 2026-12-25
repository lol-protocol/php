# Contexto para otra IA · efemerides

Proyecto dentro del monorepo `lol-protocol/php` (reglas del repo en `CLAUDE.md` de la raíz). Escribe y documenta en español.

## Qué es

Posiciones del Sol, la Luna y los planetas (Mercurio a Neptuno) en una fecha, con signo, fase lunar y aviso de signo dudoso; y lo que rodea a la fecha: retrógrados, lunas nuevas y llenas, solsticios y equinoccios, ángulos entre astros y, con coordenadas, la salida y la puesta del Sol. Aproximado: error de menos de 1° entre 3000 a. C. y 3000 d. C. (la tabla del README da el error medido contra JPL Horizons). Solo astronomía.

## Stack

- JavaScript sin dependencias y sin módulos ES: la página se abre desde disco (`file://`). Cada archivo es UMD (Node `require`, navegador con globales `Efemerides`, `EfemeridesDatos`, `EfemeridesNucleo.*`, `EfemeridesPaginaModulos.*`, `EfemeridesPagina`).
- `index.html` carga un `<script>` por archivo, en orden de dependencias.
- Port a PHP (8.1 o más, sin Composer): `php/src/Efemerides.php` es una fachada sobre `php/src/Nucleo/`.
- Python solo para cuatro herramientas con red (`herramientas/horizontes.py`, `herramientas/sucesos-horizons.py`, `herramientas/salidas-horizons.py`, `herramientas/tablas-jpl.py`); se corren con `python3 -I`, por eso cada una es un solo archivo.

## Arquitectura

- `datos/estatico/`: `modelo.json` (los elementos orbitales), `adopcion-gregoriano.json`, `referencia-horizons.json`, `referencia-sucesos.json` y `referencia-salidas.json`.
- `datos/generado/`: `modelo.js`, `adopcion.js` y `vectores.json`, generados con `herramientas/generar.js`. No se editan a mano.
- `js/nucleo/`: el cálculo (calendarios, tiempo, planetas, Luna, zodiaco, estilo antiguo, movimiento, lunas cercanas, estaciones, ángulos, salida y puesta del Sol). `js/efemerides.js` es la fachada.
- `js/pagina/`, `js/pagina.js`, `js/interfaz.js`, `js/interfaz/`, `css/pagina.css`: la página.
- Los nombres en 30 idiomas se cargan de `../astros-3d/` (`datos/generado/nombres.js` y `js/nucleo/nombres.js`); no se copian aquí.
- JS es la fuente de verdad: genera `vectores.json` y PHP se prueba contra esos vectores y contra Horizons.

## Decisiones que no se cambian sin preguntar

- **Privacidad:** ni la fecha ni el lugar salen del navegador; `js/nucleo/salida-puesta.js` no tiene port a PHP a propósito. Las fechas de personas vivas se calculan solo allí; el port a PHP es para el lado del servidor. No pongas fechas de personas reales en pruebas ni datos.
- El calendario lo elige quien lo usa, en cada fecha (juliano o gregoriano, con estilo antiguo opcional).
- Si cambias el cálculo de JS, sigue el cambio en la clase de `php/src/Nucleo/` que le corresponde y regenera los vectores.
- No se borra código sin uso: se marca `@deprecated`. Un PR por carpeta; los PR van en borrador y cada sesión fusiona los suyos en verde (ver el `CLAUDE.md` raíz).

## Comandos

```
node --test 'pruebas/js/*.test.js'
node herramientas/generar.js --comprobar
python3 -I -m unittest discover -s pruebas/herramientas -p 'test_*.py'
php php/pruebas/ejecutar.php
cd php && phpstan analyse
NODE_PATH=$(npm root -g) node pruebas/navegador/pagina.js
```
