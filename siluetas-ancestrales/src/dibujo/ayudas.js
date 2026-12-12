// Ayudas del dibujo: contexto, hash, rutas y validación.
import { BARBAS, PEINADOS, TOCADOS } from '../figura/cabeza/cabeza.js';
import { PATRONES } from '../nucleo/patrones.js';
import { validarPrenda } from '../ropa/tipos.js';
import { num } from '../nucleo/numeros.js';
import { escapar } from '../nucleo/texto.js';

export function contexto(pref) {
  const defs = new Map();
  return {
    defs,
    patron(tipo, a, b, escala = 1) {
      const f = PATRONES[tipo] ?? PATRONES.rayas;
      const e = Math.round(escala * 100) / 100;
      const id = `${pref}-p-${tipo}-${a.slice(1)}-${b.slice(1)}-${String(e).replace('.', '_')}`;
      if (!defs.has(id)) {
        const [w, h, cuerpo] = f(a, b, e);
        defs.set(id, `<pattern id="${id}" width="${num(w)}" height="${num(h)}" patternUnits="userSpaceOnUse">${cuerpo}</pattern>`);
      }
      return `url(#${id})`;
    },
  };
}

/** Hash corto y determinista (FNV-1a) para que los id de cada figura no choquen con los de otra en la misma página. */
export function hashCorto(texto) {
  let h = 0x811c9dc5;
  for (let i = 0; i < texto.length; i++) { h ^= texto.charCodeAt(i); h = Math.imul(h, 0x01000193) >>> 0; }
  return h.toString(36);
}

export const attr = (o) => Object.entries(o).filter(([, v]) => v !== undefined && v !== null && v !== false).map(([k, v]) => ` ${k}="${escapar(v)}"`).join('');

/** Gira una ruta de comandos absolutos (M, L, C, Z) `ang` grados alrededor de (cx, cy). */
export function rotarRuta(d, ang, cx, cy) {
  const r = (ang * Math.PI) / 180, co = Math.cos(r), si = Math.sin(r);
  return d.replace(/(-?\d+(?:\.\d+)?) (-?\d+(?:\.\d+)?)/g, (_, a, b) => {
    const x = Number(a) - cx, y = Number(b) - cy;
    return `${num(cx + x * co - y * si)} ${num(cy + x * si + y * co)}`;
  });
}

/** Aplica una deformación (x, y) → (x', y') a todos los puntos de una ruta de comandos absolutos. */
export function deformarRuta(d, f) {
  return d.replace(/(-?\d+(?:\.\d+)?(?:e[-+]?\d+)?) (-?\d+(?:\.\d+)?(?:e[-+]?\d+)?)/g, (_, a, b) => { const [x, y] = f(Number(a), Number(b)); return `${num(x)} ${num(y)}`; });
}

export function trazoDe(s) {
  const o = { d: s.d, fill: s.fill ?? 'none' };
  if (s.stroke) {
    o.stroke = s.stroke;
    o['stroke-width'] = s.sw ?? 1;
    o['stroke-linecap'] = s.cap ?? 'round';
    o['stroke-linejoin'] = 'round';
    if (s.dash) o['stroke-dasharray'] = s.dash;
  }
  if (s.op !== undefined && s.op !== 1) o.opacity = s.op;
  return o;
}

// Campos que solo describen a la persona en texto: no cambian el dibujo, así que no entran en el prefijo de ids.
export const CAMPOS_DESCRIPTIVOS = new Set(['titulo', 'descripcion', 'estimaciones', 'avisos', 'notas', 'coloresPrendas', 'nombresPaleta', 'confianza', 'fuentes', 'fondo', 'colorInfo', 'nombre']);

/** Un estilo de peinado, barba o tocado que no existe, o una prenda con parámetros mal escritos, lanza un error en vez de dibujarse distinto. */
export function validarPersona(persona) {
  const quiero = (campo, id, tabla, extra = []) => { if (id !== undefined && id !== null && !(id in tabla) && !extra.includes(id)) throw new Error(`${campo} desconocido: ${JSON.stringify(id)}. Disponibles: ${Object.keys(tabla).join(', ')}.`); };
  quiero('Peinado', persona.cabello?.estilo, PEINADOS);
  quiero('Barba', persona.barba?.estilo, BARBAS);
  quiero('Tocado', persona.tocado?.id, TOCADOS);
  for (const prenda of persona.prendas ?? []) validarPrenda(prenda);
}

/**
 * Versión más liviana (unos 7 % menos): las coordenadas de las formas pasan de 2 a 1 decimal (0,1 unidad de un lienzo
 * de 600 de ancho). Solo toca el atributo `d`; colores, opacidades y degradados quedan igual.
 */
export function compactar(svg) {
  return svg.replace(/ d="([^"]*)"/g, (_, d) => ` d="${d.replace(/-?\d+\.\d\d+/g, (m) => String(Math.round(Number(m) * 10) / 10))}"`);
}
