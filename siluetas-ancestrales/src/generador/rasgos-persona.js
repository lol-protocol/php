// Rasgos de la persona: sexo, edad, piel y cabello.

import { esHex, luminancia, mezclar, variar } from '../nucleo/color.js';
import { limitar } from '../nucleo/numeros.js';
import { CABELLOS, PIELES } from '../../datos/catalogo/colores/pieles-cabellos.js';
import { sumaPesos } from './etnia-persona.js';

/** «Mujer de 34 años»: el comienzo de la descripción de una persona. */
export const quienEs = (sexo, edad) => `${sexo === 'f' ? 'Mujer' : 'Hombre'} de ${edad} años`;

export function edadAleatoria(azar) {
  return Math.round(azar.ponderado([[azar.entre(3, 12), 1.2], [azar.entre(13, 19), 1], [azar.entre(20, 39), 3.4], [azar.entre(40, 59), 2.4], [azar.entre(60, 88), 1.2]]));
}

const PIEL_POR_DEFECTO = PIELES[4].hex;

/** El color de un tono pedido: un #rrggbb tal cual, o el de la lista con ese id. */
const hexDeTono = (tonos, pedido, porDefecto = tonos[0].hex) => (esHex(pedido) ? pedido : (tonos.find((t) => t.id === pedido)?.hex ?? porDefecto));

/** La variación individual de una piel o un cabello. */
const matizar = (hex, azar, luz = 0.025) => variar(hex, azar, { tono: 3, sat: 0.03, luz });

export function elegirPiel(azar, atuendo, opc, etnia) {
  if (opc.piel) return hexDeTono(PIELES, opc.piel, PIEL_POR_DEFECTO);
  // Ojo: sortea un id distinto para cada piel que compara (no uno solo), así que puede salir la de reserva. Corregirlo cambia la piel de todas las semillas.
  const hexDe = (ids) => PIELES.find((p) => p.id === azar.elegir(ids))?.hex ?? PIEL_POR_DEFECTO;
  if (etnia) {
    // Una mezcla promedia un tono de cada pueblo, según su peso.
    let acum = null, peso = 0;
    for (const x of etnia) {
      const h = hexDe(x.e.pieles);
      acum = acum === null ? h : mezclar(acum, h, x.peso / (peso + x.peso));
      peso += x.peso;
    }
    return matizar(acum, azar);
  }
  const base = hexDe(atuendo.pieles ?? PIELES.map((p) => p.id));
  return matizar(base, azar);
}

function indicePiel(hex) {
  let mejor = 0, d = 1e9;
  const l = luminancia(hex);
  PIELES.forEach((p, i) => { const dd = Math.abs(luminancia(p.hex) - l); if (dd < d) { d = dd; mejor = i; } });
  return mejor;
}

export function elegirCabello(azar, piel, edad, opc, etnia) {
  if (opc.cabello) return hexDeTono(CABELLOS, opc.cabello);
  const ip = indicePiel(piel);
  let pesos;
  if (etnia) pesos = sumaPesos(etnia, (e) => e.cabellos);
  else if (ip >= 7) pesos = [['negro', 6], ['negro-azulado', 2], ['castano-oscuro', 1]];
  else if (ip >= 3) pesos = [['negro', 5], ['negro-azulado', 2], ['castano-oscuro', 3], ['castano', 2], ['cobrizo', 0.2]];
  else pesos = [['negro', 2], ['castano-oscuro', 3], ['castano', 3], ['castano-claro', 2], ['rubio-oscuro', 1.5], ['rubio', 1.5], ['rubio-ceniza', 0.7], ['pelirrojo', 0.8], ['cobrizo', 0.6]];
  let id = azar.ponderado(pesos);
  // Canas.
  const probCanas = limitar((edad - 42) / 38, 0, 1);
  if (azar.n() < probCanas) id = azar.elegir(edad > 68 ? ['gris', 'blanco', 'blanco', 'canoso'] : ['canoso', 'gris']);
  return matizar(hexDeTono(CABELLOS, id), azar, 0.03);
}
