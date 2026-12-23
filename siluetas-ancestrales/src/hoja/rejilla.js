// Dibujo de la hoja de contacto: una figura por celda, en filas de izquierda a derecha, con su rótulo al pie.

import { ALTO_FIGURA, ALTO_TITULO, ANCHO_FIGURA, armarLamina, crearAnidador, pieDeFigura } from '../dibujo/lamina.js';
import { etapaDeEdad } from '../nucleo/edades.js';

const ANCHO_CELDA = 150;
const ALTO_PIE = 44, MARGEN = 12;
const MAX_ROTULO = 24;
const QUIEN = { infantil: { f: 'Niña', m: 'Niño' }, adulta: { f: 'Mujer', m: 'Hombre' }, mayor: { f: 'Anciana', m: 'Anciano' } };

/** Cómo se rotula a la persona al pie: niño o niña hasta los 12 años, anciano o anciana desde los 65. */
const rotuloDe = ({ sexo, edad }) => `${QUIEN[etapaDeEdad(edad)][sexo]}, ${edad} años`;

const acortar = (texto) => (texto.length > MAX_ROTULO ? `${texto.slice(0, MAX_ROTULO - 1)}…` : texto);

export function dibujarHoja(figuras, { columnas, filas, titulo, etiquetas, detalle, compacto }) {
  const anidar = crearAnidador({ detalle, compacto });
  const altoFila = ALTO_FIGURA + (etiquetas ? ALTO_PIE : 12);
  const W = columnas * ANCHO_CELDA + MARGEN * 2;
  const H = ALTO_TITULO + filas * altoFila + MARGEN;
  let cuerpo = '';
  for (const { indice, persona } of figuras) {
    const col = (indice - 1) % columnas, fila = Math.floor((indice - 1) / columnas);
    const x = MARGEN + col * ANCHO_CELDA + (ANCHO_CELDA - ANCHO_FIGURA) / 2, y = ALTO_TITULO + fila * altoFila;
    cuerpo += anidar(persona, x, y);
    if (etiquetas) cuerpo += pieDeFigura({ x: x + ANCHO_FIGURA / 2, y: y + ALTO_FIGURA + 14, principal: acortar(persona.titulo), detalle: rotuloDe(persona), cuerpoLetra: 11.5 });
  }
  return armarLamina({ ancho: W, alto: H, titulo, cuerpo });
}
