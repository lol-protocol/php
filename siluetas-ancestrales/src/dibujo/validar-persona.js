// Lo que `renderizar` comprueba antes de dibujar: las opciones de dibujo y que cada peinado, barba, tocado y prenda exista.

import { BARBAS, PEINADOS, TOCADOS } from '../figura/cabeza/cabeza.js';
import { validarDibujo } from '../generador/validacion.js';
import { validarPrenda } from '../ropa/tipos.js';

function comprobarId(campo, id, tabla) {
  if (id !== undefined && id !== null && !(id in tabla)) throw new Error(`${campo} desconocido: ${JSON.stringify(id)}. Disponibles: ${Object.keys(tabla).join(', ')}.`);
}

/** Un estilo que no existe, un parámetro de prenda mal escrito o una opción de dibujo inválida lanzan un error en vez de dibujarse distinto. */
export function validarPersona(persona, opciones) {
  validarDibujo(opciones);
  comprobarId('Peinado', persona.cabello?.estilo, PEINADOS);
  comprobarId('Barba', persona.barba?.estilo, BARBAS);
  comprobarId('Tocado', persona.tocado?.id, TOCADOS);
  for (const prenda of persona.prendas ?? []) validarPrenda(prenda);
}
