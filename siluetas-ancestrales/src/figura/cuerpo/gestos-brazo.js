// Gestos del brazo: cada función arma la línea central, los anchos y el gesto de la mano de un brazo. Las coordenadas son
// relativas al eje (x positiva hacia afuera); `lado()` de miembros.js las espeja según el lado. Los que usan las dos manos
// están en gestos-juntos.js y los que llegan a la cabeza, en gestos-cabeza.js.

import { radianes as rad } from '../../nucleo/numeros.js';
import { baseDeBrazo } from './brazo-base.js';
import { gestosDeCabeza } from './gestos-cabeza.js';
import { gestosJuntos } from './gestos-juntos.js';

/** Crea los gestos de brazo para un cuerpo. El `lado` (1 o -1) que piden algunos es el del brazo que hace el gesto. */
export function crearGestos(medidasDeBrazo) {
  const { w, y, H, pose } = medidasDeBrazo;
  const base = baseDeBrazo(medidasDeBrazo);
  const { brazoY0, S0, anchosBrazo, uBrazo, mitad, codoEn, armar, conMano } = base;
  const LInf = y.muneca - y.codo;

  // Brazo caído: el codo puede doblarse hacia afuera (`bend`, grados) y la muñeca flexionarse (`flex`).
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
    const codo = codoEn(0.064 * pose.cinturaCodo, 0.5);
    const mun = [w.cadera * 0.98 + H * 0.004, y.cintura + (y.cadera - y.cintura) * 0.72];
    return conMano('cintura', codo, mun, { flex: pose.munecas[lado] ?? 0, bulto: H * 0.006 });
  };
  // Mano sobre el pecho (como al jurar o saludar con respeto): el codo sale un poco y la muñeca llega al centro del pecho.
  const brazoPecho = (lado) => {
    const codo = codoEn(0.045, 0.45);
    const mun = [w.pecho * 0.3, y.pecho + H * 0.022];
    return conMano('pecho', codo, mun, { flex: pose.munecas[lado] ?? 0, bulto: H * 0.004 });
  };
  // Brazo extendido a un lado con la palma abierta: ofrecer, mostrar o dar la bienvenida.
  const brazoExtendido = () => {
    const codo = codoEn(0.052, 0.72);
    const mun = [codo[0] + LInf * 0.9, codo[1] + LInf * 0.12];
    return armar('extendido', codo, mun, { manoRot: 10, dedos: (pose.dedos ?? 1) * 0.6 });
  };
  // Mano en el bolsillo: el antebrazo baja hacia la cadera y la mano no se ve.
  const brazoBolsillo = () => {
    const codo = codoEn(0.03, 0.75);
    const mun = [w.cadera * 0.92, y.cadera + H * 0.012];
    return armar('bolsillo', codo, mun);
  };
  // Manos a la espalda: el brazo baja pegado al cuerpo y el antebrazo se mete hacia atrás, así que la mano no se ve.
  const brazoEspalda = () => {
    const codo = codoEn(0.012, 0.85);
    const mun = [w.cintura * 0.7, y.cadera - H * 0.02];
    return armar('espalda', codo, mun);
  };
  // Saludo: el codo baja `codo` grados bajo la horizontal y el antebrazo sube inclinado `antebrazo` grados hacia afuera.
  const brazoSaludo = () => {
    const Lu = H * 0.16, Lf = H * 0.105;
    const codo = [S0[0] + Lu * Math.cos(rad(pose.saludo.codo)), S0[1] + Lu * Math.sin(rad(pose.saludo.codo))];
    const mun = [codo[0] + Lf * Math.sin(rad(pose.saludo.antebrazo)), codo[1] - Lf * Math.cos(rad(pose.saludo.antebrazo))];
    return armar('saludo', codo, mun, { manoRot: pose.saludo.mano, dedos: pose.dedos });
  };
  return { brazoCaido, brazoCintura, brazoPecho, ...gestosJuntos(medidasDeBrazo, base), ...gestosDeCabeza(medidasDeBrazo, base), brazoExtendido, brazoBolsillo, brazoEspalda, brazoSaludo };
}
