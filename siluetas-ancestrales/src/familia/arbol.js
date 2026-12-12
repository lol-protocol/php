// Dibujo del árbol de ascendencia: una figura por persona, con su rol y su generación, en un solo SVG.

import { renderizar } from '../generador/generador.js';
import { escapar } from '../nucleo/texto.js';

const GENERACION = ['Persona', 'Padres', 'Abuelos', 'Bisabuelos'];
const ANCHO_HUECO = 150; // ancho de cada lugar de la última generación
const ANCHO_FIGURA = 130, ALTO_FIGURA = Math.round((ANCHO_FIGURA * 1000) / 600);
const ALTO_PIE = 40, ALTO_ESPACIO = 34, ALTO_TITULO = 44;
const TINTA = '#2b2620', LINEA = '#8a7f6e';

/** El <svg> de una persona como figura anidada en (x, y). */
function figuraAnidada(persona, x, y, detalle) {
  const svg = renderizar(persona, { detalle });
  return svg.replace(/^<svg [^>]*>/, `<svg x="${x}" y="${y}" width="${ANCHO_FIGURA}" height="${ALTO_FIGURA}" viewBox="0 0 600 1000" role="img">`);
}

export function dibujarArbol(personas, generaciones, detalle) {
  const W = 2 ** (generaciones - 1) * ANCHO_HUECO;
  const altoFila = ALTO_FIGURA + ALTO_PIE + ALTO_ESPACIO;
  const H = ALTO_TITULO + generaciones * altoFila;
  const yFila = (g) => ALTO_TITULO + (generaciones - 1 - g) * altoFila;
  const cx = (p) => { const i = parseInt(p.ruta.split('').map((c) => (c === 'p' ? 0 : 1)).join('') || '0', 2); return ((i + 0.5) * W) / 2 ** p.generacion; };
  const lugar = Object.fromEntries(personas.map((p) => [p.ruta, { x: cx(p), y: yFila(p.generacion) }]));
  let lineas = '', figuras = '', pies = '';

  for (const p of personas) {
    const { x, y } = lugar[p.ruta];
    figuras += figuraAnidada(p.persona, x - ANCHO_FIGURA / 2, y, detalle);
    const yTexto = y + ALTO_FIGURA + 14;
    const etnia = p.etnia ? p.etnia.map((e) => e.nombre).join(' y ') : '';
    const lema = `${etnia}${etnia ? ' · ' : ''}${p.anio < 0 ? `${-Math.round(p.anio)} a. C.` : Math.round(p.anio)}`;
    pies += `<text x="${x}" y="${yTexto}" text-anchor="middle" font-size="12" font-weight="600" fill="${TINTA}">${escapar(p.rol)}</text>`
      + `<text x="${x}" y="${yTexto + 14}" text-anchor="middle" font-size="10.5" fill="${LINEA}">${escapar(lema)}</text>`;
    // Conector con sus padres: una barra entre los dos y un tronco hasta la persona.
    const padre = lugar[`${p.ruta}p`], madre = lugar[`${p.ruta}m`];
    if (padre && madre) {
      const yBarra = y - ALTO_ESPACIO / 2;
      const yPies = padre.y + ALTO_FIGURA + ALTO_PIE - 8;
      lineas += `<path d="M${padre.x} ${yPies}V${yBarra}H${madre.x}V${yPies}M${x} ${yBarra}V${y - 2}" fill="none" stroke="${LINEA}" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>`;
    }
  }
  const nombresGen = Array.from({ length: generaciones }, (_, g) => GENERACION[g]).reverse();
  const etiquetas = nombresGen.map((n, i) => `<text x="8" y="${ALTO_TITULO + i * altoFila + 14}" font-size="11" fill="${LINEA}" font-weight="600">${escapar(n)}</text>`).join('');
  const titulo = `Árbol de ascendencia de ${generaciones} generaciones`;
  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${W} ${H}" role="img" font-family="system-ui, -apple-system, sans-serif"><title>${escapar(titulo)}</title>`
    + `<text x="${W / 2}" y="26" text-anchor="middle" font-size="16" font-weight="700" fill="${TINTA}">${escapar(titulo)}</text>`
    + `${lineas}${etiquetas}${figuras}${pies}</svg>`;
}
