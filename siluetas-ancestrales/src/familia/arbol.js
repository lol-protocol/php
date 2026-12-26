// Dibujo del árbol de ascendencia: una figura por persona, con su rol y su generación, en un solo SVG.

import { ALTO_FIGURA, ALTO_TITULO, ANCHO_FIGURA, armarLamina, crearAnidador, LINEA, pieDeFigura } from '../dibujo/lamina.js';
import { enumerar, escapar, textoDeAnio } from '../nucleo/texto.js';

const GENERACION = ['Persona', 'Padres', 'Abuelos', 'Bisabuelos'];
const ANCHO_HUECO = 150; // ancho de cada lugar de la última generación
const ALTO_PIE = 40, ALTO_ESPACIO = 34;

export function dibujarArbol(personas, { generaciones, titulo, detalle, compacto }) {
  const anidar = crearAnidador({ detalle, compacto });
  const W = 2 ** (generaciones - 1) * ANCHO_HUECO;
  const altoFila = ALTO_FIGURA + ALTO_PIE + ALTO_ESPACIO;
  const H = ALTO_TITULO + generaciones * altoFila;
  const yFila = (g) => ALTO_TITULO + (generaciones - 1 - g) * altoFila;
  const cx = (p) => { const i = parseInt(p.ruta.split('').map((c) => (c === 'p' ? 0 : 1)).join('') || '0', 2); return ((i + 0.5) * W) / 2 ** p.generacion; };
  const lugar = Object.fromEntries(personas.map((p) => [p.ruta, { x: cx(p), y: yFila(p.generacion) }]));
  let lineas = '', figuras = '', pies = '';

  for (const p of personas) {
    const { x, y } = lugar[p.ruta];
    figuras += anidar(p.persona, x - ANCHO_FIGURA / 2, y);
    const pueblo = enumerar((p.etnia ?? []).map((e) => e.nombre));
    pies += pieDeFigura({ x, y: y + ALTO_FIGURA + 14, principal: p.rol, detalle: [pueblo, textoDeAnio(p.anio)].filter(Boolean).join(' · ') });
    // Conector con sus padres: una barra entre los dos y un tronco hasta la persona.
    const padre = lugar[`${p.ruta}p`], madre = lugar[`${p.ruta}m`];
    if (padre && madre) {
      const yBarra = y - ALTO_ESPACIO / 2;
      const yPies = padre.y + ALTO_FIGURA + ALTO_PIE - 8;
      lineas += `<path d="M${padre.x} ${yPies}V${yBarra}H${madre.x}V${yPies}M${x} ${yBarra}V${y - 2}" fill="none" stroke="${LINEA}" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>`;
    }
  }
  const nombresGen = GENERACION.slice(0, generaciones).reverse(); // la fila de arriba es la más antigua
  const etiquetas = nombresGen.map((n, i) => `<text x="8" y="${ALTO_TITULO + i * altoFila + 14}" font-size="11" fill="${LINEA}" font-weight="600">${escapar(n)}</text>`).join('');
  return armarLamina({ ancho: W, alto: H, titulo, cuerpo: `${lineas}${etiquetas}${figuras}${pies}` });
}
