# Contexto para otra IA · citas-pos

Carpeta `citas-pos/` del monorepo `lol-protocol/php`. Se responde y documenta en español. Antes de tocar nada, lee `CLAUDE.md` de la raíz del repositorio.

## Qué es
Apoyo de marketing para Contrastocolor (el etiquetador POS de `etiquetador-pos/`): citas célebres de dominio público, coloreadas por categoría UPOS, para el sitio y el correo. Hoy solo `spa`, 6 citas candidatas, 5 verificadas.

## Stack y dependencias
- PHP 8.3 (la CI también prueba 8.4), **sin Composer ni autoloader**. `src/cargar.php` carga una lista fija de módulos: un archivo nuevo en `src/` hay que añadirlo ahí.
- Dentro del repo: `../etiquetador-pos/` (Python 3.10+, genera el segundo etiquetador) y `../Listado-colores/exportes/lexico-ud.tsv`.
- Pruebas de navegador: Node y Playwright con Chromium, en `pruebas/navegador/`.

## Arquitectura (`src/`)
`base/` (json, texto, fechas, idiomas, consola, proceso) · `citas/` (leer y validar `citas.json`) · `revisiones/` (registro CSV y sus filas, revisor automático, segundo etiquetador) · `fuentes/` (bajar y guardar extractos) · `paleta/` · `frases/` (palabras y ejemplos) · `render/` (fragmentos HTML, hoja CSS, juego) · `prototipo/`. Los scripts están en `bin/`.

Datos: `datos/estaticos/` (a mano: paleta, idiomas, frases de prueba) y `datos/dinamicos/` (crece: `citas.json`, `revisiones.csv`, `fuentes/`, `segundo-etiquetador.json`). `generado/` lo escribe el generador: no se edita a mano.

## Decisiones que no se cambian sin preguntar
- Códigos de idioma ISO 639-3 (`spa`), nunca de 2 letras.
- Una cita no se publica sin una fila firmada por una persona en `revisiones.csv`.
- **Nunca escribas una cita de memoria:** el texto sale de un extracto guardado con su SHA-256.
- Una cita verificada necesita 6 a 20 palabras, su edición y dos fuentes de dominios distintos con extracto distinto.
- No se borra código sin uso: se marca `@deprecated`.

## Convención `--comprobar`
Un script genera algo y, con `--comprobar`, verifica que lo guardado esté al día sin escribir. Sale con 1 si no.

## Comandos (desde la raíz del repo)
Ver `00-LEEME.md`: las 8 comprobaciones de arriba, más `phpstan analyse` (nivel 6) desde `citas-pos/`. Cada una por separado, para ver su código de salida.

## Flujo de trabajo
Un PR por carpeta, en borrador. Se fusiona con squash cuando **todos** los checks terminan en verde y no hay conflicto. Rama de esta sesión: `ccr-2f5db49f-fykro0`; para reiniciarla tras un merge: `git checkout -B <rama> origin/master`, y luego `git merge -s ours origin/<rama>` y un push normal (nunca forzado).

## Trampas conocidas
- Los helpers de prueba están en `pruebas/ayudas/base.php` (`pasa`, `rechaza`, `verdadero`, `correr`…); cada archivo de `pruebas/casos/` añade a un mismo arreglo `$pruebas`.
- El revisor automático da `dudoso`, no error, ante una ficha mal formada: es el contrato.
- `CITAS_POS_HOY=AAAA-MM-DD` fija la fecha; las fechas de consulta no pueden ser futuras.
