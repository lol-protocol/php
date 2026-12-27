# Contexto para otra IA: web-animations/

Carpeta de un monorepo (`lol-protocol/php`). Lee antes `CLAUDE.md` de la raíz del repositorio: manda
sobre este archivo. La persona escribe en español: responde y documenta en español.

## Qué es
Galería de demostración de 36 animaciones en HTML, CSS y JS puro, sin framework ni bundler. Sin
servidor, sin build de producción: lo que está en `src/` es exactamente lo que carga el navegador.

## Stack y reglas
- Las páginas usan `<script>` clásicos con variables globales, no módulos ES: así se abren con doble clic
  (`file://`). `bin/` y `tests/*.mjs` sí son módulos ES de Node. Sin TypeScript.
- Node solo para herramientas de desarrollo: los dos `bin/build-common*.js` (generan los artefactos
  compartidos) y las pruebas (`node --test` no se usa; son scripts sueltos con `node archivo.mjs`,
  más Playwright para abrir páginas reales en Chromium).
- Sin dependencias propias de runtime. La única `devDependency` es `playwright` (ver versión exacta
  en `package.json`: no la copies de memoria en otro archivo, revisa el valor real primero).
- Cada `animacion-<id>.{html,css,js}` es independiente y usa `common.js`/`common.css` (los artefactos
  generados, no los módulos sueltos) más, si corresponde, su propio JS.

## Arquitectura
- `src/animations/`: las 36 páginas (`animacion-a.html` … `animacion-aj.html`), su `index.html`
  (galería, con `gallery.css`, `gallery-modal.css` y `clipboard.js`), `gallery-controller.js` (filtros y render de la galería) y `gallery-modal.js`
  (modal de detalles y «Copiar iframe»). Los metadatos de las 36 para la galería están en
  `data/catalog.js`, no en esta carpeta.
- `src/helpers/common.js` y `src/helpers/common.css`: artefactos **generados**, no se editan a mano.
  Se arman desde los módulos de `src/helpers/common/` con `bin/build-common.js` (JS) y
  `bin/build-common-css.js` (CSS). Si cambias algo ahí, edita el módulo correspondiente y corre el
  script generador, nunca el artefacto directamente.
- `src/helpers/common/gears.js`: engranajes SVG que encajan, que usan las animaciones T y AB.
- `index.html` (raíz de la carpeta): solo redirige a la galería, para cuando se despliega.
- `src/helpers/animation-templates.js`: plantillas compartidas que no entraron en el reparto anterior.
- `tests/`: `gallery-metadata.mjs`, `smoke.mjs`, `particles-in-bounds.mjs`, `matrix-rain.mjs`, `physics-object.mjs`,
  `common-helpers.mjs`, `gallery-modal.mjs`, `gallery-controls.mjs`, `animation-motion.mjs`,
  `scene-geometry.mjs`, `scene-behaviour.mjs`, `adapts-to-viewer.mjs` y
  `manual-suites.mjs` corren en CI; lo que comparten está en `support.mjs`. `animation-validation.js`,
  `accessibility-tests.js` y `performance-tests.js` son las suites manuales de `tests/index.html`:
  heredan de `SuiteBase` (`suite-base.js`) y `manual-suites.mjs` comprueba que funcionan.
- `manifiesto.tsv`: un renglón por archivo versionado, generado por `.github/scripts/manifiesto.py`
  (compartido por todo el monorepo). La columna `descripcion` la escribe una persona (o tú) y el
  script la conserva entre regeneraciones; el resto lo recalcula siempre. Nunca la edites a mano
  durante un conflicto de git: resuelve los demás archivos, y para esta corre de nuevo el script.

## Decisiones a respetar
- Al modularizar, los 36 `animacion-<id>.*` no se tocan: solo lo compartido (los errores sí se arreglan en ellos). Fue una decisión explícita
  de la persona (no inventar un alcance más amplio).
- Patrón para modularizar sin romper consumidores: partir el código fuente en módulos de una sola
  responsabilidad bajo `<nombre>/`, y un `bin/build-<nombre>.js` que los concatena de vuelta al mismo
  archivo y ruta pública de siempre (`--comprobar` falla si el artefacto quedó desactualizado). Así
  ningún HTML existente cambia su `<script src>`/`<link href>`.
- No borres código sin uso: márcalo `@deprecated`. `_Garbage/` se conserva, no se limpia.
- Color: el degradado empieza en `#4f63d2` (antes `#667eea`, decisión de la persona) para que el texto
  blanco llegue a 4,5:1. `tests/accessibility-tests.js` falla si un texto de la galería baja de ahí.
- La convención `--comprobar` (generar y comprobar que lo committeado sigue al día) es la del resto
  del repo (`Listado-paises/`, etc.): no inventes otra forma de validar un generado.

## Comandos (desde `web-animations/`)
- Instalar y probar: `npm ci && npx playwright install --with-deps chromium && npm test` (en un contenedor con Chromium ya instalado pero de otra
  versión: `CHROMIUM=/ruta/al/chromium npm test`).
- Regenerar un artefacto compartido: `node bin/build-common.js` (o `--comprobar` para solo validar).
- Regenerar el manifiesto (desde la raíz del repo): `python3 .github/scripts/manifiesto.py web-animations`.
- Revisar enlaces de los `.md` (desde la raíz): `python3 .github/scripts/comprobar-enlaces-md.py web-animations`.

## CI
`.github/workflows/pruebas-web-animations.yml`: `ubuntu-24.04`, Node 22 (el mínimo de `package.json`), instala Chromium con
la acción `.github/actions/instalar-chromium` y corre `npm test`. Solo corre si cambia esta carpeta o ese
workflow. Los PR van en borrador y los fusiona la sesión que los abrió cuando terminan todos
los checks en verde y sin conflictos, sin preguntar (regla de la persona, en el `CLAUDE.md` raíz).
