# Contexto para otra IA: siluetas-ancestrales

Carpeta del monorepo `lol-protocol/php`. Las reglas del repo están en `../CLAUDE.md`: se responde y documenta en español.

## Stack
- JavaScript puro en módulos ES, Node 22 o más, **sin dependencias** de npm. Salida: SVG (texto).
- Páginas estáticas `galeria.html` y `prendas.html`, que cargan `dist/siluetas-ancestrales.js` (`window.SiluetasAncestrales`).
- Los scripts de la galería están en `galeria/`: clásicos y no módulos ES, porque un `import` no funciona al abrir la página desde el disco.
- Chromium solo para `bin/exportar.js` (PNG y PDF). Python 3 solo para el manifiesto, con el script común del repo.

## Arquitectura
- `src/generador/`: de las opciones a la persona (JSON simple). `validacion.js` comprueba las opciones (con `comprobaciones.js`); `persona-vestida.js` elige entre atuendo del catálogo y ropa nueva.
- `src/dibujo/`: de la persona al SVG. `validar-persona.js` comprueba lo que se va a dibujar, colores incluidos.
- `src/figura/` (cuerpo, cabeza, espalda), `src/ropa/` (plantillas y sus tipos), `src/nucleo/` (azar, color, números, texto, tablas).
- `src/familia/` (árbol de ascendencia), `src/hoja/` (hoja de contacto), `src/cobertura.js` (cobertura por país).
- `datos/catalogo/`: atuendos, prendas, etnias y colores. `src/index.js` es la API; `src/index.d.ts`, sus tipos a mano.
- `dist/` y `ejemplos/` son generados: no se editan.

## Dependencias con otras carpetas
- `bin/cobertura.js` lee `../Listado-paises/priorizacion.csv`; el manifiesto usa `../.github/scripts/manifiesto.py`.

## Decisiones que no se cambian sin preguntar
- **No se inventan referencias:** `fuente` queda vacía hasta que una persona la ponga, y sin ella no hay confianza `alta`.
- La misma semilla da siempre la misma figura: el orden de las llamadas al azar es parte del resultado.
- La vista lateral es solo un plan (`docs/vista-lateral.md`), sin código.
- El código sin uso no se borra: va a `_Garbage/` o se marca `@deprecated`.
- Nada de datos de personas reales. La etnia es una pista estadística, no un dato de la persona.
- Un PR por carpeta, en borrador; quien lo abre lo fusiona con squash cuando todos los checks están en verde.

## Comandos
- Probar: `node --test 'pruebas/**/*.test.js'` y `node bin/construir.js --comprobar`.
- Tras cambiar `src/` o `datos/`: `node bin/construir.js`.
- Manifiesto, desde la raíz del repo: `python3 .github/scripts/manifiesto.py siluetas-ancestrales` (y `--comprobar`).
- Generar: `node bin/generar.js --ayuda`. Exportar: `node bin/exportar.js entrada.svg salida.png`.
- Publicar la galería: `bash despliegue/desplegar-vps.sh` (simula) y `--aplicar` (ver `00-LEEME.md`).
