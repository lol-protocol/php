// Láminas: un SVG con título y varias figuras dentro. Lo usan el árbol de familia y la hoja de contacto.

import { compactar, renderizar } from './renderizar.js';
import { escapar } from '../nucleo/texto.js';

export const ANCHO_FIGURA = 130, ALTO_FIGURA = Math.round((ANCHO_FIGURA * 1000) / 600);
export const ALTO_TITULO = 44;
export const TINTA = '#2b2620', LINEA = '#8a7f6e';

/** El SVG completo de una lámina: el título arriba, centrado, y `cuerpo` debajo. */
export function armarLamina({ ancho, alto, titulo, cuerpo }) {
  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${ancho} ${alto}" role="img" font-family="system-ui, -apple-system, sans-serif"><title>${escapar(titulo)}</title>`
    + `<text x="${ancho / 2}" y="26" text-anchor="middle" font-size="16" font-weight="700" fill="${TINTA}">${escapar(titulo)}</text>${cuerpo}</svg>`;
}

/** Las dos líneas al pie de una figura: `principal` en negrita y `detalle` debajo, más claro. */
export function pieDeFigura({ x, y, principal, detalle, cuerpoLetra = 12 }) {
  return `<text x="${x}" y="${y}" text-anchor="middle" font-size="${cuerpoLetra}" font-weight="600" fill="${TINTA}">${escapar(principal)}</text>`
    + `<text x="${x}" y="${y + 14}" text-anchor="middle" font-size="10.5" fill="${LINEA}">${escapar(detalle)}</text>`;
}

/**
 * Devuelve una función (persona, x, y) → `<svg>` anidado en ese lugar. Dos personas idénticas tienen el mismo prefijo de
 * ids; desde la segunda se le agrega un número, para que ningún id se repita en el documento.
 */
export function crearAnidador({ detalle, compacto = false }) {
  const vistos = new Map();
  return (persona, x, y) => {
    let svg = renderizar(persona, { detalle });
    const pref = /<defs><\w+ id="(x[0-9a-z]+)/.exec(svg)[1];
    const veces = vistos.get(pref) ?? 0;
    vistos.set(pref, veces + 1);
    if (veces) svg = svg.replace(new RegExp(`(id="|#)${pref}`, 'g'), `$1${pref}r${veces}`);
    if (compacto) svg = compactar(svg);
    return svg.replace(/^<svg [^>]*>/, `<svg x="${x}" y="${y}" width="${ANCHO_FIGURA}" height="${ALTO_FIGURA}" viewBox="0 0 600 1000" role="img">`);
  };
}
