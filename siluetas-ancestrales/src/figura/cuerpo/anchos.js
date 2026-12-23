// Anchos del cuerpo en cada punto de referencia (cuello, hombro, pecho, cintura, cadera…), según la edad, el sexo y la corpulencia.

import { limitar, lerp } from '../../nucleo/numeros.js';
import { SEMIANCHOS } from './medidas-base.js';

/** `H`: altura en píxeles; `u`: 0 niño pequeño a 1 adulto; `corp`: corpulencia numérica. Devuelve { cuello, hombro, pecho, … }. */
export function anchosDelCuerpo({ H, u, sexo, corp, edad }) {
  const esF = sexo === 'f' ? 1 : 0;
  const ancho = (k, factor = 1) => {
    const adulto = lerp(SEMIANCHOS[k][1], SEMIANCHOS[k][2], esF);
    return H * lerp(SEMIANCHOS[k][0], adulto, u) * factor;
  };
  // La corpulencia ensancha tronco y piernas más que el cuello y las muñecas; los mayores pierden hombro.
  const mayor = limitar((edad - 55) / 40, 0, 1);
  const c = (extra = 1) => 1 + (corp - 1) * extra;
  const w = {
    cuello: ancho('cuello', c(0.4)),
    hombro: ancho('hombro', c(0.45) * (1 - 0.04 * mayor)),
    pecho: ancho('pecho', c(0.9)),
    cintura: ancho('cintura', c(1.35) * (1 + 0.06 * mayor * (corp > 0.95 ? 1 : 0))),
    cadera: ancho('cadera', c(1.0)),
    muslo: ancho('muslo', c(1.1)),
    rodilla: ancho('rodilla', c(0.6)),
    pantorrilla: ancho('pantorrilla', c(0.8)),
    tobillo: ancho('tobillo', c(0.3)),
    brazoSup: ancho('brazoSup', c(1.0)),
    codo: ancho('codo', c(0.7)),
    muneca: ancho('muneca', c(0.35)),
  };
  return w;
}
