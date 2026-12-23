# Pendientes de web-animations/

Prioridad: 🔴 alta · 🟡 media · 🟢 baja.

## 🟡 Despliegue
- 🟡 `despliegue/desplegar-vps.sh` no se probó contra un VPS real: no sé el servidor ni la ruta.
  Prueba primero la simulación (sin argumentos) en el servidor.
- 🟢 Falta decidir si `vps-setup/` debe servir esta carpeta; hoy no la menciona, y esta galería
  tampoco aparece en ningún otro lugar del repo con una URL pública.

## 🟡 Las 3 suites de pruebas manuales no corren en CI
`tests/accessibility-tests.js`, `tests/animation-validation.js` y `tests/performance-tests.js`
(810 LOC en total, con `tests/suite-base.js`) más `tests/index.html` (458 LOC) se abren a mano en el navegador. Automatizarlas
no se pidió todavía; si se hace, que sea en un PR aparte, sin mezclarlo con lo demás de esta lista.

## 🟢 Cobertura de pruebas
Unas 10-12 `animacion-<id>.js` con lógica propia (no solo `AnimationToggle` básico) no están
referenciadas por ninguna prueba (columna `pruebas` de `manifiesto.tsv` en `n/a`). Es la razón de la
nota de calidad baja de esos archivos en el manifiesto: no es un error, es la fórmula del manifiesto
penalizando la falta de cobertura.
