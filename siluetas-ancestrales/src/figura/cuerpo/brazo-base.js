// Lo que comparten los gestos del brazo: el hombro, los anchos, dónde cae un codo y cómo se arma la línea central.

import { lerp, unitario } from '../../nucleo/numeros.js';

/** Las piezas comunes de los gestos para un cuerpo (medidas `w` e `y`, altura `H`). */
export function baseDeBrazo({ w, y, H }) {
  const brazoY0 = y.hombro + H * 0.02;
  const S0 = [w.hombro - w.brazoSup * 0.95, brazoY0];
  const anchosBrazo = [w.brazoSup * 1.08, w.brazoSup, w.codo, ((w.codo + w.muneca) / 2) * 1.04, w.muneca];
  const uBrazo = [brazoY0, (brazoY0 + y.codo) / 2, y.codo, (y.codo + y.muneca) / 2, y.muneca];
  const mitad = (p, q) => [(p[0] + q[0]) / 2, (p[1] + q[1]) / 2];
  /** Codo a `afuera` del hombro (fracción de la altura) y a `baja` del camino entre `desde` y la cintura. */
  const codoEn = (afuera, baja, desde = y.axila) => [S0[0] + H * afuera, lerp(desde, y.cintura, baja)];
  /** Arma un brazo que pasa por `codo` y `mun` (la muñeca). `bulto`: cuánto sale el brazo entre el hombro y el codo; `extra`: cómo va la mano. */
  const armar = (tipo, codo, mun, extra = {}, bulto = 0) => {
    const m1 = mitad(S0, codo);
    return { tipo, linea: [S0, [m1[0] + bulto, m1[1]], codo, mitad(codo, mun), mun], anchos: anchosBrazo, u: uBrazo, ...extra };
  };
  /** Como `armar`, con la mano cerrada que sigue al antebrazo; `flex` la gira (grados) y `caida` aplana su inclinación. */
  const conMano = (tipo, codo, mun, { flex = 0, bulto = 0, caida = 1 } = {}) => {
    const m2 = mitad(codo, mun);
    return armar(tipo, codo, mun, { manoDir: unitario([mun[0] - m2[0], (mun[1] - m2[1]) * caida]), manoFlex: flex }, bulto);
  };

  return { brazoY0, S0, anchosBrazo, uBrazo, mitad, codoEn, armar, conMano };
}
