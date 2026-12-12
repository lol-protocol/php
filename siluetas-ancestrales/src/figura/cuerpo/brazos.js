// Brazos del cuerpo: caído, con la mano en la cintura, el pecho o el bolsillo, en saludo, juntos, cruzados y en jarras.
// Las coordenadas son relativas al eje (x positiva hacia afuera); `lado()` de miembros.js las espeja según el lado.

import { lerp } from '../../nucleo/numeros.js';

/**
 * Devuelve { 1: brazo, '-1': brazo } con la línea central, los anchos y el gesto de la mano de cada uno.
 * `grados0`: ángulo del brazo caído; `saludoLado`/`saludoLados`: quién saluda (ver `medidas`).
 */
export function armarBrazos({ w, y, H, pose, grados0, saludoLado, saludoLados }) {
  // Brazos. Las coordenadas son relativas al eje (x positiva hacia afuera); `lado()` las espeja según el lado.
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
  const brazoCintura = (lado = ladoLibre) => {
    const codo = [S0[0] + H * 0.064 * pose.cinturaCodo, lerp(y.axila, y.cintura, 0.5)];
    const mun = [w.cadera * 0.98 + H * 0.004, y.cintura + (y.cadera - y.cintura) * 0.72];
    const m1 = mitad(S0, codo), m2 = mitad(codo, mun);
    const dir = unit([mun[0] - m2[0], mun[1] - m2[1]]);
    return { tipo: 'cintura', linea: [S0, [m1[0] + H * 0.006, m1[1]], codo, m2, mun], anchos: anchosBrazo, u: uBrazo, manoDir: dir, manoFlex: pose.munecas[lado] ?? 0 };
  };
  // Mano sobre el pecho (como al jurar o saludar con respeto): el codo sale un poco y la muñeca llega al centro del pecho.
  const brazoPecho = () => {
    const codo = [S0[0] + H * 0.045, lerp(y.axila, y.cintura, 0.45)];
    const mun = [w.pecho * 0.3, y.pecho + H * 0.022];
    const m1 = mitad(S0, codo), m2 = mitad(codo, mun);
    const dir = unit([mun[0] - m2[0], mun[1] - m2[1]]);
    return { tipo: 'pecho', linea: [S0, [m1[0] + H * 0.004, m1[1]], codo, m2, mun], anchos: anchosBrazo, u: uBrazo, manoDir: dir, manoFlex: pose.munecas[ladoLibre] ?? 0 };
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
  // Mano en el bolsillo: el antebrazo baja hacia la cadera y la mano no se ve.
  const brazoBolsillo = () => {
    const codo = [S0[0] + H * 0.03, lerp(y.axila, y.cintura, 0.75)];
    const mun = [w.cadera * 0.92, y.cadera + H * 0.012];
    const m1 = mitad(S0, codo), m2 = mitad(codo, mun);
    return { tipo: 'bolsillo', linea: [S0, m1, codo, m2, mun], anchos: anchosBrazo, u: uBrazo };
  };
  // Saludo: el codo baja `codo` grados bajo la horizontal y el antebrazo sube inclinado `antebrazo` grados hacia afuera.
  const brazoSaludo = () => {
    const Lu = H * 0.16, Lf = H * 0.105;
    const codo = [S0[0] + Lu * Math.cos(rad(pose.saludo.codo)), S0[1] + Lu * Math.sin(rad(pose.saludo.codo))];
    const mun = [codo[0] + Lf * Math.sin(rad(pose.saludo.antebrazo)), codo[1] - Lf * Math.cos(rad(pose.saludo.antebrazo))];
    return { tipo: 'saludo', linea: [S0, mitad(S0, codo), codo, mitad(codo, mun), mun], anchos: anchosBrazo, u: uBrazo, manoRot: pose.saludo.mano, dedos: pose.dedos };
  };

  const ladoLibre = saludoLado ? -saludoLado : 1; // el brazo que lleva la pose especial (cintura, bolsillo)
  const anguloDe = (s) => (pose.angulos ? pose.angulos[s] : grados0);
  const brazos = {};
  // `pose.manos` ('juntas' o 'cruzados') ocupa los dos brazos, así que solo vale sin saludo.
  const manos = saludoLados.length === 0 ? pose.manos : undefined;
  for (const s of [1, -1]) {
    if (saludoLados.includes(s)) brazos[s] = brazoSaludo();
    else if (manos === 'juntas') brazos[s] = brazoJuntas();
    else if (manos === 'plegaria') brazos[s] = brazoJuntas(true);
    else if (manos === 'jarras') brazos[s] = brazoCintura(s);
    else if (manos === 'cruzados') brazos[s] = brazoCruzado(s > 0 ? 0 : 1);
    else if (s === ladoLibre && pose.brazoLibre === 'pecho') brazos[s] = brazoPecho();
    else if (s === ladoLibre && pose.brazoLibre === 'cintura') brazos[s] = brazoCintura();
    else if (s === ladoLibre && pose.brazoLibre === 'bolsillo') brazos[s] = brazoBolsillo();
    else brazos[s] = brazoCaido(anguloDe(s), pose.codos[s] ?? 0, pose.munecas[s] ?? 0);
  }
  return brazos;
}
