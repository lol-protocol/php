# Contexto para otra IA: web-animations/

Carpeta de un monorepo (`lol-protocol/php`). Lee antes `CLAUDE.md` de la raíz del repositorio: manda
sobre este archivo. La persona escribe en español: responde y documenta en español.

## Qué es
Galería de demostración de 36 animaciones en HTML, CSS y JS puro, sin framework ni bundler. Sin
servidor, sin build de producción: lo que está en `src/` es exactamente lo que carga el navegador.

## Stack y reglas
- JavaScript clásico con módulos ES nativos (`type: module` en `package.json`), sin TypeScript.
- Node solo para herramientas de desarrollo: los dos `bin/build-common*.js` (generan los artefactos
  compartidos) y las pruebas (`node --test` no se usa; son scripts sueltos con `node archivo.mjs`,
  más Playwright para abrir páginas reales en Chromium).
- Sin dependencias propias de runtime. La única `devDependency` es `playwright` (ver versión exacta
  en `package.json`: no la copies de memoria en otro archivo, revisa el valor real primero).
- Cada `animacion-<id>.{html,css,js}` es independiente y usa `common.js`/`common.css` (los artefactos
  generados, no los módulos sueltos) más, si corresponde, su propio JS.

## Arquitectura
- `src/animations/`: las 36 páginas (`animacion-a.html` … `animacion-aj.html`), su `index.html`
  (galería), `data.js` (metadatos de las 36 para la galería; puede estar en `data/catalog.js` si el
  PR que lo mueve ya se fusionó — revisa cuál de los dos existe), `gallery-controller.js` (filtros y
  render de la galería) y `dashboard-interactive.js` (modal de detalles y «Copiar iframe»).
- `src/helpers/common.js` y `src/helpers/common.css`: artefactos **generados**, no se editan a mano.
  Se arman desde los módulos de `src/helpers/common/` con `bin/build-common.js` (JS) y
  `bin/build-common-css.js` (CSS, solo si ese PR ya se fusionó). Si cambias algo ahí, edita el módulo
  correspondiente y corre el script generador, nunca el artefacto directamente.
- `src/helpers/animation-templates.js`: plantillas compartidas que no entraron en el reparto anterior.
- `tests/`: `gallery-metadata.mjs`, `smoke.mjs`, `particles-in-bounds.mjs`, `physics-object.mjs`,
  `toggles-y-red.mjs`, `dashboard-modal.mjs` corren en CI. `accessibility-tests.js`,
  `animation-validation.js` y `performance-tests.js` (más `tests/index.html`) son manuales: se abren
  en el navegador a mano, no corren en CI (ver `02-PENDIENTES.md`).
- `manifiesto.tsv`: un renglón por archivo versionado, generado por `.github/scripts/manifiesto.py`
  (compartido por todo el monorepo). La columna `descripcion` la escribe una persona (o tú) y el
  script la conserva entre regeneraciones; el resto lo recalcula siempre. Nunca la edites a mano
  durante un conflicto de git: resuelve los demás archivos, y para esta corre de nuevo el script.

## Decisiones a respetar
- No tocar los 36 `animacion-<id>.*` al modularizar: solo lo compartido. Fue una decisión explícita
  de la persona (no inventar un alcance más amplio).
- Patrón para modularizar sin romper consumidores: partir el código fuente en módulos de una sola
  responsabilidad bajo `<nombre>/`, y un `bin/build-<nombre>.js` que los concatena de vuelta al mismo
  archivo y ruta pública de siempre (`--comprobar` falla si el artefacto quedó desactualizado). Así
  ningún HTML existente cambia su `<script src>`/`<link href>`.
- No borres código sin uso: márcalo `@deprecated`. `_Garbage/` se conserva, no se limpia.
- La convención `--comprobar` (generar y comprobar que lo committeado sigue al día) es la del resto
  del repo (`Listado-paises/`, etc.): no inventes otra forma de validar un generado.

## Estado de ramas (al escribir esto, 2026-12-12)
El trabajo de modularización quedó en 3 PR abiertos, basados cada uno en `master` por separado, **sin
combinar entre sí todavía**: módulos de `common.css` (`claude/web-animations-modular-css`), mover
`data.js` a `data/catalog.js` (`claude/web-animations-data-folder`) y separar estilos/lógica de la
galería fuera de `index.html` (`claude/web-animations-split-gallery`). Si vas a fusionarlos o a
trabajar sobre más de uno: el segundo de los dos que toque `src/animations/index.html` va a chocar
contra el primero (una rama cambia la ruta del `<script>` de `data.js`, la otra reemplaza el
`<style>` por un `<link>` a `gallery.css`, en el mismo bloque `<head>`) — se resuelve combinando
ambos cambios a mano, y `manifiesto.tsv` se resuelve regenerando, nunca a mano.

## Comandos (desde `web-animations/`)
- Instalar y probar: `npm ci && npm test` (en un contenedor con Chromium ya instalado pero de otra
  versión: `CHROMIUM=/ruta/al/chromium npm test`).
- Regenerar un artefacto compartido: `node bin/build-common.js` (o `--comprobar` para solo validar).
- Regenerar el manifiesto (desde la raíz del repo): `python3 .github/scripts/manifiesto.py web-animations`.
- Revisar enlaces de los `.md` (desde la raíz): `python3 .github/scripts/comprobar-enlaces-md.py web-animations`.

## CI
`.github/workflows/pruebas-web-animations.yml`: `ubuntu-24.04`, Node 22, instala Chromium con
`npx playwright install --with-deps` y corre `npm test`. Solo corre si cambia esta carpeta o ese
workflow. Los PR van en borrador y los fusiona la persona, nunca la IA por su cuenta.
