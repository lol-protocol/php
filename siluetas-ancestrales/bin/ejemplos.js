// Cómo se dibuja cada entrada de datos/ejemplos.json. Lo usan construir.js y la prueba que compara los SVG commiteados.

import { generarFamilia, generarHoja, generarSVG } from '../src/index.js';

/** El SVG de un ejemplo de datos/ejemplos.json: una persona, un árbol de familia (`tipo: 'familia'`) o una hoja de contacto (`tipo: 'hoja'`). */
export function svgDeEjemplo(e) {
  if (e.tipo === 'familia') return generarFamilia(e.opciones).svg;
  if (e.tipo === 'hoja') return generarHoja(e.opciones).svg;
  return generarSVG(e.opciones);
}
