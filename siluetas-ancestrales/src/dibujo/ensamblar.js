// Ensamblado final del SVG: sombra en el suelo, definiciones, fondo, título, inclinación y reflejo de la vista de espalda.

import { LIENZO } from '../figura/cuerpo/cuerpo.js';
import { num } from '../nucleo/numeros.js';
import { escapar } from '../nucleo/texto.js';
import { definicionesBase } from './definiciones.js';

/** Arma el `<svg>` con las capas ya dibujadas (`cuerpo`) y las definiciones (degradados, formas y recorte) del pintor. */
export function ensamblarSvg({ persona, M, cuerpo, pref, espalda, plano, fondo, ctx, degradados, caminos, idsSilueta }) {
  const { cx } = M;
  const suelo = plano ? '' : `<ellipse cx="${cx}" cy="${LIENZO.suelo + 1}" rx="${num(M.H * 0.2)}" ry="${num(M.H * 0.017)}" fill="url(#${pref}-su)"/>`;

  const inclina = M.pose.inclinacion ?? 0;
  const defs = [
    ...definicionesBase(pref, espalda),
    ...degradados.values(),
    ...ctx.defs.values(),
    ...caminos,
    `<clipPath id="${pref}s">${idsSilueta.map((id) => `<use href="#${id}"/>`).join('')}</clipPath>`,
  ].join('');
  const bg = fondo && fondo !== 'ninguno' ? `<rect width="${LIENZO.ancho}" height="${LIENZO.alto}" fill="${escapar(fondo)}"/>` : '';
  const titulo = persona.titulo ? `<title>${escapar(persona.titulo)}</title>` : '';
  const desc = persona.descripcion ? `<desc>${escapar(persona.descripcion)}${espalda ? ' Vista de espalda.' : ''}</desc>` : '';
  const figura0 = Math.abs(inclina) > 0.02 ? `<g transform="rotate(${num(inclina)} ${cx} ${LIENZO.suelo})">${cuerpo}</g>` : cuerpo;
  // De espalda la figura es la del frente reflejada: su mano derecha queda a la derecha de quien mira.
  const figura = espalda ? `<g data-vista="espalda" transform="translate(${LIENZO.ancho} 0) scale(-1 1)">${suelo}${figura0}</g>` : figura0;
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${LIENZO.ancho} ${LIENZO.alto}" role="img">${titulo}${desc}<defs>${defs}</defs>${bg}${espalda ? '' : suelo}${figura}</svg>`;
  return svg;
}
