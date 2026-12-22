// Dibujo de la hoja de contacto: una figura por celda, en filas de izquierda a derecha, con su rótulo al pie.

import { renderizar } from '../generador/generador.js';
import { escapar } from '../nucleo/texto.js';

const ANCHO_CELDA = 150;
const ANCHO_FIGURA = 130, ALTO_FIGURA = Math.round((ANCHO_FIGURA * 1000) / 600);
const ALTO_PIE = 44, ALTO_TITULO = 44, MARGEN = 12;
const MAX_ROTULO = 24;
const TINTA = '#2b2620', LINEA = '#8a7f6e';
/** Cómo se rotula a la persona al pie: niño o niña hasta los 12 años, anciano o anciana desde los 65. */
function rotuloDe({ sexo, edad }) {
  const f = sexo === 'f';
  const quien = edad <= 12 ? (f ? 'Niña' : 'Niño') : edad >= 65 ? (f ? 'Anciana' : 'Anciano') : (f ? 'Mujer' : 'Hombre');
  return `${quien}, ${edad} años`;
}

/** El <svg> de una persona como figura anidada en (x, y). */
function figuraAnidada(persona, x, y, detalle) {
  const svg = renderizar(persona, { detalle });
  return svg.replace(/^<svg [^>]*>/, `<svg x="${x}" y="${y}" width="${ANCHO_FIGURA}" height="${ALTO_FIGURA}" viewBox="0 0 600 1000" role="img">`);
}

const acortar = (texto) => (texto.length > MAX_ROTULO ? `${texto.slice(0, MAX_ROTULO - 1)}…` : texto);

export function dibujarHoja(figuras, { columnas, filas, titulo, etiquetas, detalle }) {
  const altoFila = ALTO_FIGURA + (etiquetas ? ALTO_PIE : 12);
  const W = columnas * ANCHO_CELDA + MARGEN * 2;
  const H = ALTO_TITULO + filas * altoFila + MARGEN;
  let cuerpo = '';
  for (const { indice, persona } of figuras) {
    const col = (indice - 1) % columnas, fila = Math.floor((indice - 1) / columnas);
    const x = MARGEN + col * ANCHO_CELDA + (ANCHO_CELDA - ANCHO_FIGURA) / 2, y = ALTO_TITULO + fila * altoFila;
    cuerpo += figuraAnidada(persona, x, y, detalle);
    if (etiquetas) {
      const cx = MARGEN + col * ANCHO_CELDA + ANCHO_CELDA / 2, yTexto = y + ALTO_FIGURA + 14;
      cuerpo += `<text x="${cx}" y="${yTexto}" text-anchor="middle" font-size="11.5" font-weight="600" fill="${TINTA}">${escapar(acortar(persona.titulo))}</text>`
        + `<text x="${cx}" y="${yTexto + 14}" text-anchor="middle" font-size="10.5" fill="${LINEA}">${escapar(rotuloDe(persona))}</text>`;
    }
  }
  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${W} ${H}" role="img" font-family="system-ui, -apple-system, sans-serif"><title>${escapar(titulo)}</title>`
    + `<text x="${W / 2}" y="26" text-anchor="middle" font-size="16" font-weight="700" fill="${TINTA}">${escapar(titulo)}</text>${cuerpo}</svg>`;
}
