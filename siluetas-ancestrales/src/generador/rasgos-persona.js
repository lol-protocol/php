// Rasgos de la persona: sexo, edad, piel y cabello.

import { esHex, luminancia, mezclar, variar } from '../nucleo/color.js';
import { limitar } from '../nucleo/numeros.js';
import { CABELLOS, PIELES } from '../../datos/catalogo/colores/pieles-cabellos.js';
import { ETNIAS } from '../../datos/catalogo/etnias/index.js';
import { sumaPesos } from './etnia-persona.js';

export const SEXOS = { f: 'mujer', m: 'hombre' };

/** Prefijos de atuendos que reclaman las demás etnias (todas las que no son `id`). */
export const PREFIJOS_AJENOS = (id) => ETNIAS.filter((e) => e.id !== id).flatMap((e) => e.prefijos ?? []);

export function edadAleatoria(azar) {
  return Math.round(azar.ponderado([[azar.entre(3, 12), 1.2], [azar.entre(13, 19), 1], [azar.entre(20, 39), 3.4], [azar.entre(40, 59), 2.4], [azar.entre(60, 88), 1.2]]));
}

export function elegirPiel(azar, atuendo, opc, etnia) {
  if (opc.piel) return esHex(opc.piel) ? opc.piel : (PIELES.find((x) => x.id === opc.piel)?.hex ?? PIELES[4].hex);
  const hexDe = (ids) => (PIELES.find((p) => p.id === azar.elegir(ids)) ?? PIELES[4]).hex;
  if (etnia) {
    // Una mezcla promedia un tono de cada pueblo, según su peso.
    let acum = null, peso = 0;
    for (const x of etnia) {
      const h = hexDe(x.e.pieles);
      acum = acum === null ? h : mezclar(acum, h, x.peso / (peso + x.peso));
      peso += x.peso;
    }
    return variar(acum, azar, { tono: 3, sat: 0.03, luz: 0.025 });
  }
  const base = hexDe(atuendo.pieles ?? PIELES.map((p) => p.id));
  return variar(base, azar, { tono: 3, sat: 0.03, luz: 0.025 });
}

function indicePiel(hex) {
  let mejor = 0, d = 1e9;
  const l = luminancia(hex);
  PIELES.forEach((p, i) => { const dd = Math.abs(luminancia(p.hex) - l); if (dd < d) { d = dd; mejor = i; } });
  return mejor;
}

export function elegirCabello(azar, piel, edad, opc, etnia) {
  if (opc.cabello) return esHex(opc.cabello) ? opc.cabello : (CABELLOS.find((c) => c.id === opc.cabello)?.hex ?? CABELLOS[0].hex);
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
  const base = CABELLOS.find((c) => c.id === id).hex;
  return variar(base, azar, { tono: 3, sat: 0.03, luz: 0.03 });
}
