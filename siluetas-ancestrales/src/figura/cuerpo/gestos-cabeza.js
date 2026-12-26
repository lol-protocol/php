// Gestos que llevan la mano a la cabeza: la mano en el mentón y la de visera.

import { girarVector, radianes as rad, unitario } from '../../nucleo/numeros.js';

export function gestosDeCabeza({ y, pose }, { brazoY0, S0, codoEn, armar }) {
  // El punto se da en unidades de la cabeza (x en semianchos, `yy` en alturas desde la
  // coronilla), y gira con ella.
  const alto = y.menton - y.cabeza;
  const enCabeza = (x, yy, lado) => {
    const [dx, dy] = girarVector([x * alto * 0.38, y.cabeza + yy * alto - y.hombro], rad(pose.cabeza ?? 0) * lado);
    return [dx, y.hombro + dy];
  };
  /** Codo de la visera, hacia afuera: a `L1` del hombro y a `L2` de la muñeca. */
  const codoHaciaAfuera = (mun, L1, L2) => {
    const v = [mun[0] - S0[0], mun[1] - S0[1]], d = Math.hypot(v[0], v[1]) || 1;
    const k = Math.max(1, (d / (L1 + L2)) * 1.02); // si no alcanza (la cabeza grande de la infancia), el brazo se estira
    const a = (d * d + (L1 * k) ** 2 - (L2 * k) ** 2) / (2 * d), h = Math.sqrt(Math.max(0, (L1 * k) ** 2 - a * a));
    const u = [v[0] / d, v[1] / d], n = u[1] <= 0 ? 1 : -1; // de las dos soluciones, la de más afuera
    return [S0[0] + u[0] * a - u[1] * h * n, S0[1] + u[1] * a + u[0] * h * n];
  };
  /** La mano va de la muñeca `mun` hacia `punta`. */
  const brazoACabeza = (tipo, mun, codo, punta) => armar(tipo, codo, mun, { manoDir: unitario([punta[0] - mun[0], punta[1] - mun[1]]), manoFlex: 0 });
  const LSup = y.codo - brazoY0, LInf = y.muneca - y.codo;
  // Mano en el mentón: el codo pegado al costado y el puño bajo la barbilla.
  const brazoMenton = (lado) => {
    const mun = enCabeza(0.42, 1.2, lado), punta = enCabeza(0.12, 0.96, lado);
    return brazoACabeza('menton', mun, codoEn(0.014, 0.42), punta);
  };
  // Mano de visera sobre la frente, como quien mira a lo lejos.
  const brazoVisera = (lado) => {
    const mun = enCabeza(1.14, 0.36, lado), punta = enCabeza(0.1, 0.25, lado);
    return brazoACabeza('visera', mun, codoHaciaAfuera(mun, LSup * 0.95, LInf * 1.1), punta);
  };
  return { brazoMenton, brazoVisera };
}
