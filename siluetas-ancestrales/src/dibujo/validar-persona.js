// Lo que `renderizar` comprueba antes de dibujar: las opciones de dibujo y que cada peinado, barba, tocado y prenda exista.

import { BARBAS, PEINADOS, TOCADOS } from '../figura/cabeza/cabeza.js';
import { validarDibujo } from '../generador/validacion.js';
import { validarPrenda } from '../ropa/tipos.js';
import { esHex } from '../nucleo/color.js';

function comprobarId(campo, id, tabla) {
  if (id !== undefined && id !== null && !Object.hasOwn(tabla, id)) throw new Error(`${campo} desconocido: ${JSON.stringify(id)}. Disponibles: ${Object.keys(tabla).join(', ')}.`);
}

/** Los colores van dentro del SVG: solo se admite #rrggbb, para que un texto cualquiera no pueda meter código en él. */
function comprobarColor(campo, valor) {
  if (valor !== undefined && valor !== null && !esHex(valor)) throw new Error(`${campo} no válido: ${JSON.stringify(valor)}. Debe ser #rrggbb.`);
}

/** `colores` de una prenda o de un tocado: un objeto con al menos `principal`. */
function comprobarColores(donde, colores) {
  if (colores === null || typeof colores !== 'object') throw new Error(`${donde}: falta «colores», un objeto { principal, secundario, ribete, detalle } con colores #rrggbb.`);
  if (colores.principal === undefined || colores.principal === null) throw new Error(`${donde}: falta el color «principal» en «colores».`);
  for (const [rol, valor] of Object.entries(colores)) comprobarColor(`${donde}: color «${rol}»`, valor);
}

const ROLES = ['principal', 'secundario', 'ribete', 'detalle'];
/** Corre `dibujar`; si falla y a `colores` le faltan papeles (algunas variantes usan más que el principal), el error dice cuáles. */
export function dibujarConColores(donde, colores, dibujar) {
  try { return dibujar(); } catch (e) {
    const faltan = ROLES.filter((rol) => !colores[rol]);
    throw faltan.length ? new Error(`${donde}: no se pudo dibujar; en «colores» falta ${faltan.join(', ')}.`, { cause: e }) : e;
  }
}

/** Un estilo que no existe, un parámetro de prenda mal escrito o una opción de dibujo inválida lanzan un error en vez de dibujarse distinto. */
export function validarPersona(persona, opciones) {
  validarDibujo(opciones);
  comprobarId('Peinado', persona.cabello?.estilo, PEINADOS);
  comprobarId('Barba', persona.barba?.estilo, BARBAS);
  comprobarId('Tocado', persona.tocado?.id, TOCADOS);
  comprobarColor('Color de piel', persona.piel);
  comprobarColor('Color de cabello', persona.cabello?.color);
  comprobarColor('Color de barba', persona.barba?.color);
  if (persona.tocado) comprobarColores(`Tocado «${persona.tocado.id}»`, persona.tocado.colores);
  if (!Array.isArray(persona.prendas)) throw new Error('La persona no trae «prendas»: debe ser una lista (puede estar vacía).');
  persona.prendas.forEach((prenda, i) => {
    if (prenda === null || typeof prenda !== 'object') throw new Error(`La prenda ${i + 1} debe ser un objeto { plantilla, params, colores }.`);
    validarPrenda(prenda);
    comprobarColores(`Prenda «${prenda.id ?? prenda.plantilla}»`, prenda.colores);
  });
}
