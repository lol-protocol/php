# Pendientes de web-animations/

Prioridad: 🔴 alta · 🟡 media · 🟢 baja.

## 🔴 Fusionar los 3 PR de modularización
Están verdes y sin conflicto contra `master` **cada uno por separado**, pero no entre sí:

| PR | Rama | Qué hace |
|---|---|---|
| #919 | `claude/web-animations-modular-css` | `common.css` en 6 módulos por responsabilidad |
| #921 | `claude/web-animations-data-folder` | `data.js` → `data/catalog.js` |
| #922 | `claude/web-animations-split-gallery` | saca estilos y lógica de la galería fuera de `index.html` |

Al fusionar el segundo de #921 y #922 (en cualquier orden), chocan en `src/animations/index.html`:
una rama cambia la ruta del `<script>` de `data.js`, la otra reemplaza el `<style>` embebido por un
`<link>` a `gallery.css`, en el mismo bloque `<head>`. Se resuelve combinando ambos cambios (quedan
las dos líneas, no hay que elegir). `README.md` y `manifiesto.tsv` también van a chocar entre sí,
igual que ya pasó al fusionar #915: README se resuelve combinando la prosa de ambos lados,
`manifiesto.tsv` nunca a mano — se resuelve regenerándolo con
`python3 .github/scripts/manifiesto.py web-animations` después de resolver lo demás.

## 🟡 Despliegue
- 🟡 `despliegue/desplegar-vps.sh` no se probó contra un VPS real: no sé el servidor ni la ruta.
  Prueba primero la simulación (sin argumentos) en el servidor.
- 🟢 Falta decidir si `vps-setup/` debe servir esta carpeta; hoy no la menciona, y esta galería
  tampoco aparece en ningún otro lugar del repo con una URL pública.

## 🟡 Las 3 suites de pruebas manuales no corren en CI
`tests/accessibility-tests.js`, `tests/animation-validation.js` y `tests/performance-tests.js`
(948 LOC en total) más `tests/index.html` (457 LOC) se abren a mano en el navegador. Automatizarlas
no se pidió todavía; si se hace, que sea en un PR aparte, sin mezclarlo con lo demás de esta lista.

## 🟢 Cobertura de pruebas
Unas 10-12 `animacion-<id>.js` con lógica propia (no solo `AnimationToggle` básico) no están
referenciadas por ninguna prueba (columna `pruebas` de `manifiesto.tsv` en `n/a`). Es la razón de la
nota de calidad baja de esos archivos en el manifiesto: no es un error, es la fórmula del manifiesto
penalizando la falta de cobertura.
