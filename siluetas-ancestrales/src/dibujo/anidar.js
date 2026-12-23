// Figuras dentro de otro SVG: lo usan el árbol de familia y la hoja de contacto.

import { compactar, renderizar } from './renderizar.js';

export const ANCHO_FIGURA = 130, ALTO_FIGURA = Math.round((ANCHO_FIGURA * 1000) / 600);
export const TINTA = '#2b2620', LINEA = '#8a7f6e';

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
