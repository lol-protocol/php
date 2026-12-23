// Pintor de una figura: registra las formas (<path>) una sola vez, les da degradados y sombras propias y entrega
// las capas listas para dibujar con <use>. Las funciones devueltas dibujan en este orden: `capa` (formas con volumen),
// `detalles` (trazos) y `figuras` (cabello, barba y tocado, con o sin giro).

import { mezclar } from '../nucleo/color.js';
import { deformar } from '../figura/cuerpo/cuerpo.js';
import { attr, trazoDe } from './elementos-svg.js';
import { deformarRuta } from '../nucleo/rutas.js';

const TONOS = {
  piel: { sombra: '#5a1c10', luz: '#ffe6c4' },
  pelo: { sombra: '#0c0710', luz: '#eadfcf' },
  tela: { sombra: '#1a1230', luz: '#fff3da' },
};

/** Degradado de un color: luz a la izquierda, terminador y sombra cálida a la derecha (invertido de espaldas). */
function degradadoDe({ id, hex, tipo, alto, espalda }) {
  const t = TONOS[tipo] ?? TONOS.tela, e = alto ? 1.2 : 1;
  const st = (o, c) => `<stop offset="${o}" stop-color="${c}"/>`;
  return `<linearGradient id="${id}" x1="${espalda ? 1 : 0}" y1="0" x2="${espalda ? 0 : 1}" y2="0.22">${st(0, mezclar(hex, t.sombra, 0.12 * e))}${st(0.13, mezclar(hex, t.luz, 0.14))}${st(0.33, mezclar(hex, t.luz, 0.28 * e))}${st(0.58, hex)}${st(0.82, mezclar(hex, t.sombra, 0.3 * e))}${st(1, mezclar(hex, t.sombra, 0.52 * e))}</linearGradient>`;
}

/** Sombra suave de un grupo de formas, recortada a la silueta (`${pref}s`) y desplazada según la vista. */
function sombraProyectadaDe(ids, { pref, alto, espalda }) {
  return `<g clip-path="url(#${pref}s)" opacity="${alto ? 0.44 : 0.34}"><g filter="url(#${pref}-bl)" transform="translate(${espalda ? -3.5 : 3.5} 5)" fill="#1c0f0c">${ids.map((id) => `<use href="#${id}"/>`).join('')}</g></g>`;
}

/** Detalles (trazos, botones, ribetes): se dibujan tal cual; los marcados `suave` van desenfocados, como pliegues. */
function detallesDe(lista, { W, plano, pref }) {
  let duros = '', suaves = '';
  for (const s of lista) {
    const trazo = `<path${attr(trazoDe({ ...s, d: W(s.d) }))}/>`;
    if (s.suave && !plano) suaves += trazo; else duros += trazo;
  }
  return duros + (suaves ? `<g filter="url(#${pref}-bs)">${suaves}</g>` : '');
}

/** `M`: medidas del cuerpo; `pref`: prefijo de ids de esta figura; `nivel`: 'minimo' | 'medio' | 'alto'; `contorno`: 'ninguno' | 'suave'. */
export function crearPintor({ M, pref, espalda, nivel, contorno }) {
  const alto = nivel === 'alto';
  const plano = nivel === 'minimo';
  const caminos = [], idsSilueta = [], degradados = new Map();
  let nForma = 0;
  const def = deformar(M);
  const W = def ? (d) => deformarRuta(d, def) : (d) => d;
  const reg = (d0) => { const d = W(d0); const id = `${pref}f${nForma++}`; caminos.push(`<path id="${id}" d="${d}"/>`); idsSilueta.push(id); return id; };

  /** Degradado propio de un color (se registra una sola vez por id). */
  const grad = (hex, tipo) => {
    const id = `${pref}-g-${alto ? 'a' : 'm'}-${tipo}-${hex.slice(1)}`;
    if (!degradados.has(id)) degradados.set(id, degradadoDe({ id, hex, tipo, alto, espalda }));
    return `url(#${id})`;
  };

  const sombraProyectada = (ids) => sombraProyectadaDe(ids, { pref, alto, espalda });

  /** Capa de formas: su sombra proyectada sobre lo de abajo y luego los rellenos con degradado. */
  const capa = (piezas, tipo = 'tela') => {
    if (!piezas.length) return '';
    const ids = piezas.map((p) => reg(p.d));
    let out = plano ? '' : sombraProyectada(ids);
    piezas.forEach((p, i) => {
      const op = p.op !== undefined && p.op !== 1 ? p.op : undefined;
      const esHex = typeof p.fill === 'string' && p.fill.startsWith('#');
      const rellena = plano || p.plano || !esHex ? p.fill : grad(p.fill, tipo);
      out += `<use${attr({ href: `#${ids[i]}`, fill: rellena, opacity: op })}/>`;
      if (!plano && !p.plano && p.volumen !== false) {
        if (!esHex) out += `<use href="#${ids[i]}" fill="url(#${pref}-sh)" opacity="0.6"/>`;
        if (alto) out += `<use href="#${ids[i]}" fill="url(#${pref}-sv)" opacity="0.5"/>`;
      }
      if (contorno === 'suave' && esHex) out += `<use${attr({ href: `#${ids[i]}`, fill: 'none', stroke: mezclar(p.fill, '#000000', 0.35), 'stroke-width': 1, opacity: 0.35 })}/>`;
    });
    return out;
  };

  const detalles = (lista) => detallesDe(lista, { W, plano, pref });

  /** Capas con relleno y trazos sueltos (cabello, barba, tocado). */
  const figuras = (lista, tipo, girar) => {
    let out = '';
    for (const s0 of lista) {
      const s = girar ? { ...s0, d: girar(s0.d) } : s0;
      if (s.fill === 'none') out += detalles([s]);
      else out += capa([s], tipo);
    }
    return out;
  };

  return { capa, detalles, figuras, caminos, idsSilueta, degradados };
}
