// Gestos del brazo: cada función arma la línea central, los anchos y el gesto de la mano de un brazo. Las coordenadas son
// relativas al eje (x positiva hacia afuera); `lado()` de miembros.js las espeja según el lado.

import { lerp } from '../../nucleo/numeros.js';

/** Crea los gestos de brazo para un cuerpo. El `lado` (1 o -1) que piden algunos es el del brazo que hace el gesto. */
export function crearGestos({ w, y, H, pose }) {
  const brazoY0 = y.hombro + H * 0.02;
  const S0 = [w.hombro - w.brazoSup * 0.95, brazoY0];
  const anchosBrazo = [w.brazoSup * 1.08, w.brazoSup, w.codo, ((w.codo + w.muneca) / 2) * 1.04, w.muneca];
  const uBrazo = [brazoY0, (brazoY0 + y.codo) / 2, y.codo, (y.codo + y.muneca) / 2, y.muneca];
  const unit = (v) => { const l = Math.hypot(v[0], v[1]) || 1; return [v[0] / l, v[1] / l]; };
  const mitad = (p, q) => [(p[0] + q[0]) / 2, (p[1] + q[1]) / 2];

  // Brazo caído: el codo puede doblarse hacia afuera (`bend`, grados) y la muñeca flexionarse (`flex`).
  const rad = (g) => (g * Math.PI) / 180;
  const brazoCaido = (grados, bend = 0, flex = 0) => {
    const a1 = rad(grados), a2 = rad(grados + bend);
    const codo = [S0[0] + (y.codo - brazoY0) * Math.tan(a1), y.codo];
    const mun = [codo[0] + (y.muneca - y.codo) * Math.tan(a2), y.muneca];
    const m1 = mitad(S0, codo), m2 = mitad(codo, mun);
    const dd = bend > 3 ? H * 0.003 : 0; // el antebrazo abulta un poco al doblar
    const linea = [S0, [m1[0], m1[1]], codo, [m2[0] + dd, m2[1]], mun];
    return { tipo: 'caido', linea, anchos: anchosBrazo, u: uBrazo, mano: { ang: grados + bend + flex } };
  };
  // Mano en la cintura: codo hacia afuera y muñeca sobre la cadera.
  const brazoCintura = (lado) => {
    const codo = [S0[0] + H * 0.064 * pose.cinturaCodo, lerp(y.axila, y.cintura, 0.5)];
    const mun = [w.cadera * 0.98 + H * 0.004, y.cintura + (y.cadera - y.cintura) * 0.72];
    const m1 = mitad(S0, codo), m2 = mitad(codo, mun);
    const dir = unit([mun[0] - m2[0], mun[1] - m2[1]]);
    return { tipo: 'cintura', linea: [S0, [m1[0] + H * 0.006, m1[1]], codo, m2, mun], anchos: anchosBrazo, u: uBrazo, manoDir: dir, manoFlex: pose.munecas[lado] ?? 0 };
  };
  // Mano sobre el pecho (como al jurar o saludar con respeto): el codo sale un poco y la muñeca llega al centro del pecho.
  const brazoPecho = (lado) => {
    const codo = [S0[0] + H * 0.045, lerp(y.axila, y.cintura, 0.45)];
    const mun = [w.pecho * 0.3, y.pecho + H * 0.022];
    const m1 = mitad(S0, codo), m2 = mitad(codo, mun);
    const dir = unit([mun[0] - m2[0], mun[1] - m2[1]]);
    return { tipo: 'pecho', linea: [S0, [m1[0] + H * 0.004, m1[1]], codo, m2, mun], anchos: anchosBrazo, u: uBrazo, manoDir: dir, manoFlex: pose.munecas[lado] ?? 0 };
  };
  // Manos juntas al frente (a la cintura o, en plegaria, al pecho), brazos cruzados sobre el pecho y manos en jarras: afectan a los dos brazos.
  const brazoJuntas = (alto = false) => {
    // `alto`: las manos juntas a la altura del pecho (plegaria); si no, a la de la cintura.
    const codo = [S0[0] + H * (alto ? 0.04 : 0.024), lerp(y.axila, y.cintura, alto ? 0.55 : 0.8)];
    const mun = alto ? [w.pecho * 0.1, y.pecho + H * 0.03] : [w.cintura * 0.12, y.cintura + (y.cadera - y.cintura) * 0.45];
    const m1 = mitad(S0, codo), m2 = mitad(codo, mun);
    const dir = unit([mun[0] - m2[0], mun[1] - m2[1]]);
    return { tipo: 'juntas', linea: [S0, m1, codo, m2, mun], anchos: anchosBrazo, u: uBrazo, manoDir: dir, manoFlex: 0 };
  };
  const brazoCruzado = (orden) => {
    const codo = [S0[0] + H * 0.036, lerp(y.pecho, y.cintura, 0.55) + orden * H * 0.006];
    const mun = [-w.pecho * (0.62 - orden * 0.08), y.pecho + H * (0.03 + orden * 0.012)];
    const m1 = mitad(S0, codo), m2 = mitad(codo, mun);
    const dir = unit([mun[0] - m2[0], mun[1] - m2[1]]);
    return { tipo: 'cruzado', linea: [S0, m1, codo, m2, mun], anchos: anchosBrazo, u: uBrazo, manoDir: dir, manoFlex: 0 };
  };
  // Una mano sujeta la muñeca de la otra, delante del vientre (`orden` 1: la que sujeta, un poco más arriba y afuera).
  const brazoMuneca = (orden) => {
    const codo = [S0[0] + H * 0.018, lerp(y.axila, y.cintura, 0.88)];
    const mun = [w.cintura * (orden ? 0.42 : 0.2), y.cadera - H * (orden ? 0.022 : 0.012)];
    const m1 = mitad(S0, codo), m2 = mitad(codo, mun);
    const dir = unit([mun[0] - m2[0], (mun[1] - m2[1]) * 0.8]);
    return { tipo: 'juntas', linea: [S0, m1, codo, m2, mun], anchos: anchosBrazo, u: uBrazo, manoDir: dir, manoFlex: 0 };
  };
  // Las dos manos sobre el pecho, una encima de la otra (`orden` 1: la de encima).
  const brazoPechoCruzado = (orden) => {
    const codo = [S0[0] + H * 0.034, lerp(y.axila, y.cintura, 0.6)];
    const mun = [w.pecho * 0.26, y.pecho + H * (orden ? 0.014 : 0.03)];
    const m1 = mitad(S0, codo), m2 = mitad(codo, mun);
    const dir = unit([mun[0] - m2[0], mun[1] - m2[1]]);
    return { tipo: 'pecho', linea: [S0, m1, codo, m2, mun], anchos: anchosBrazo, u: uBrazo, manoDir: dir, manoFlex: 0 };
  };
  // El antebrazo cruzado bajo el pecho que sostiene el codo del otro brazo (la pose pensativa).
  const brazoSosten = () => {
    const codo = [S0[0] + H * 0.022, lerp(y.pecho, y.cintura, 0.86)];
    const mun = [-w.pecho * 0.5, y.cintura - H * 0.002];
    const m1 = mitad(S0, codo), m2 = mitad(codo, mun);
    return { tipo: 'cruzado', linea: [S0, m1, codo, m2, mun], anchos: anchosBrazo, u: uBrazo, manoDir: unit([mun[0] - m2[0], mun[1] - m2[1]]), manoFlex: 0 };
  };

  // Gestos que llevan la mano a la cabeza: el punto se da en unidades de la cabeza (x en semianchos, `yy` en alturas desde la
  // coronilla), y gira con ella.
  const alto = y.menton - y.cabeza;
  const enCabeza = (x, yy, lado) => {
    const a = rad(pose.cabeza ?? 0) * lado, dx = x * alto * 0.38, dy = y.cabeza + yy * alto - y.hombro;
    return [dx * Math.cos(a) - dy * Math.sin(a), y.hombro + dx * Math.sin(a) + dy * Math.cos(a)];
  };
  /** Codo de la visera, hacia afuera: a `L1` del hombro y a `L2` de la muñeca. */
  const codoHaciaAfuera = (mun, L1, L2) => {
    const v = [mun[0] - S0[0], mun[1] - S0[1]], d = Math.hypot(v[0], v[1]) || 1;
    const k = Math.max(1, (d / (L1 + L2)) * 1.02); // si no alcanza (la cabeza grande de la infancia), el brazo se estira
    const a = (d * d + (L1 * k) ** 2 - (L2 * k) ** 2) / (2 * d), h = Math.sqrt(Math.max(0, (L1 * k) ** 2 - a * a));
    const u = [v[0] / d, v[1] / d], n = u[1] <= 0 ? 1 : -1; // de las dos soluciones, la de más afuera
    return [S0[0] + u[0] * a - u[1] * h * n, S0[1] + u[1] * a + u[0] * h * n];
  };
  const brazoACabeza = (tipo, mun, codo, dir) => ({ tipo, linea: [S0, mitad(S0, codo), codo, mitad(codo, mun), mun], anchos: anchosBrazo, u: uBrazo, manoDir: unit(dir), manoFlex: 0 });
  const LSup = y.codo - brazoY0, LInf = y.muneca - y.codo;
  // Mano en el mentón: el codo pegado al costado y el puño bajo la barbilla.
  const brazoMenton = (lado) => {
    const mun = enCabeza(0.42, 1.2, lado), punta = enCabeza(0.12, 0.96, lado);
    return brazoACabeza('menton', mun, [S0[0] + H * 0.014, lerp(y.axila, y.cintura, 0.42)], [punta[0] - mun[0], punta[1] - mun[1]]);
  };
  // Mano de visera sobre la frente, como quien mira a lo lejos.
  const brazoVisera = (lado) => {
    const mun = enCabeza(1.14, 0.36, lado), punta = enCabeza(0.1, 0.25, lado);
    return brazoACabeza('visera', mun, codoHaciaAfuera(mun, LSup * 0.95, LInf * 1.1), [punta[0] - mun[0], punta[1] - mun[1]]);
  };
  // Brazo extendido a un lado con la palma abierta: ofrecer, mostrar o dar la bienvenida.
  const brazoExtendido = () => {
    const codo = [S0[0] + H * 0.052, lerp(y.axila, y.cintura, 0.72)];
    const mun = [codo[0] + LInf * 0.9, codo[1] + LInf * 0.12];
    return { tipo: 'extendido', linea: [S0, mitad(S0, codo), codo, mitad(codo, mun), mun], anchos: anchosBrazo, u: uBrazo, manoRot: 10, dedos: (pose.dedos ?? 1) * 0.6 };
  };
  // Mano en el bolsillo: el antebrazo baja hacia la cadera y la mano no se ve.
  const brazoBolsillo = () => {
    const codo = [S0[0] + H * 0.03, lerp(y.axila, y.cintura, 0.75)];
    const mun = [w.cadera * 0.92, y.cadera + H * 0.012];
    const m1 = mitad(S0, codo), m2 = mitad(codo, mun);
    return { tipo: 'bolsillo', linea: [S0, m1, codo, m2, mun], anchos: anchosBrazo, u: uBrazo };
  };
  // Manos a la espalda: el brazo baja pegado al cuerpo y el antebrazo se mete hacia atrás, así que la mano no se ve.
  const brazoEspalda = () => {
    const codo = [S0[0] + H * 0.012, lerp(y.axila, y.cintura, 0.85)];
    const mun = [w.cintura * 0.7, y.cadera - H * 0.02];
    const m1 = mitad(S0, codo), m2 = mitad(codo, mun);
    return { tipo: 'espalda', linea: [S0, m1, codo, m2, mun], anchos: anchosBrazo, u: uBrazo };
  };
  // Saludo: el codo baja `codo` grados bajo la horizontal y el antebrazo sube inclinado `antebrazo` grados hacia afuera.
  const brazoSaludo = () => {
    const Lu = H * 0.16, Lf = H * 0.105;
    const codo = [S0[0] + Lu * Math.cos(rad(pose.saludo.codo)), S0[1] + Lu * Math.sin(rad(pose.saludo.codo))];
    const mun = [codo[0] + Lf * Math.sin(rad(pose.saludo.antebrazo)), codo[1] - Lf * Math.cos(rad(pose.saludo.antebrazo))];
    return { tipo: 'saludo', linea: [S0, mitad(S0, codo), codo, mitad(codo, mun), mun], anchos: anchosBrazo, u: uBrazo, manoRot: pose.saludo.mano, dedos: pose.dedos };
  };
  return { brazoCaido, brazoCintura, brazoPecho, brazoJuntas, brazoCruzado, brazoMuneca, brazoPechoCruzado, brazoSosten, brazoMenton, brazoVisera, brazoExtendido, brazoBolsillo, brazoEspalda, brazoSaludo };
}
