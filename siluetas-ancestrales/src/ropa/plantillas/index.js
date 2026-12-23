// Plantillas de prendas. Cada una recibe las medidas del cuerpo (M), sus parámetros (p), los colores ya
// resueltos (k: principal, secundario, ribete, detalle) y un contexto (ctx.patron) y devuelve:
//   { atras: [...], partes: [...], detalles: [...] }
// `atras` va detrás del cuerpo, `partes` son las piezas que se funden en una sola silueta con contorno y
// `detalles` (trazos, botones, ribetes) se dibujan encima. Las medidas son fracciones de la altura (H).

import { tunica } from './tunica.js';
import { pantalon } from './pantalon.js';
import { falda } from './falda.js';
import { taparrabo } from './taparrabo.js';
import { capa } from './capa.js';
import { poncho } from './poncho.js';
import { drapeado } from './drapeado.js';
import { chaqueta } from './chaqueta.js';
import { delantal } from './delantal.js';
import { faja } from './faja.js';
import { bandolera } from './bandolera.js';
import { chal } from './chal.js';
import { cuello } from './cuello.js';
import { calzado } from './calzado.js';
import { accesorio } from './accesorio.js';
import { mono } from './mono.js';
export { yLargo, anchoEn } from './medidas.js';
export { finManga } from './mangas.js';
export { ESCOTES_SIN_HOMBRO } from './torso.js';

export const PLANTILLAS = { tunica, pantalon, falda, taparrabo, capa, poncho, drapeado, chaqueta, delantal, faja, bandolera, chal, cuello, calzado, accesorio, mono };
/** @deprecated Sin uso desde 2026-12: las listas salen de PARAMS (ropa/tipos.js). */
export const PLANTILLAS_ID = Object.keys(PLANTILLAS);

/** Orden de dibujo por ranura (menor = más al fondo). */
export const ORDEN_RANURAS = {
  capa_atras: 10, calzado: 20, inferior: 30, torso: 40, sobre: 50, faja: 60, capa: 70, cuello: 80, accesorio: 90,
};
