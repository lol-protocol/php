// Poses del cuerpo: la rígida, la casual (distinta con cada semilla), las infantiles y de mayores, y su normalización.

import { limitar } from '../../nucleo/numeros.js';

/** Estilos de saludo: cuánto baja el codo bajo la horizontal (menos grados = el codo más arriba), cuánto se inclina el antebrazo hacia afuera y cuánto gira la mano (grados). */
export const SALUDOS_ESTILO = Object.freeze({
  alto: { codo: 22, antebrazo: 5, mano: 0 }, // el codo casi a la altura del hombro y la mano muy arriba
  medio: { codo: 55, antebrazo: 15, mano: 0 }, // el de siempre
  bajo: { codo: 76, antebrazo: 32, mano: 12 }, // un saludo discreto: el codo pegado al cuerpo y la mano a la altura del pecho
  inclinado: { codo: 45, antebrazo: 34, mano: 22 }, // el antebrazo y la mano inclinados hacia afuera
});

/** Pose simétrica y rígida (la de las primeras versiones). */
export const POSE_FIRME = Object.freeze({
  modo: 'firme', cabeza: 0, inclinacion: 0, carga: 0, abre: 1, giro: 10, brazoLibre: 'abajo', angulos: null,
  saludo: { codo: 55, antebrazo: 15, mano: 0 },
  // Articulaciones: hombros inclinados (grados), columna curvada (fracción de la altura), codos y muñecas por lado (grados).
  hombros: 0, columna: 0, codos: { 1: 0, '-1': 0 }, munecas: { 1: 0, '-1': 0 }, cinturaCodo: 1, dedos: 1,
});

const redondear = (v, d = 1) => Math.round(v * 10 ** d) / 10 ** d + 0; // + 0 evita el -0

/**
 * Pose casual y distinta cada vez: la cabeza inclinada, el cuerpo apoyado en una pierna, los pies más o menos abiertos,
 * el brazo libre caído, en la cintura o en el bolsillo, y el saludo con otro ángulo de codo, antebrazo y mano.
 * Además, y siempre levemente: un hombro más alto que el otro, la columna con una curva suave, los codos algo doblados,
 * las muñecas flexionadas y los dedos más o menos abiertos. `intensidad` (0 a 1) escala todas esas variaciones.
 * `carga`: -1 o 1 es el lado (de quien mira) que carga el peso; 0, ambos.
 */
export function poseAleatoria(azar, intensidad = 1, perfil) {
  const k = limitar(intensidad, 0, 1.5);
  const v = (a, b, d = 1) => redondear(azar.entre(a, b) * k, d);
  if (perfil === 'infantil' || perfil === 'mayor') return poseSegunEdad(azar, k, perfil);
  return {
    modo: 'casual',
    cabeza: v(-7, 7),
    inclinacion: v(-1.4, 1.4, 2),
    carga: azar.ponderado([[-1, 3], [1, 3], [0, 2]]),
    abre: redondear(1 + (azar.entre(0.85, 1.5) - 1) * k, 2),
    giro: redondear(azar.entre(6, 20)),
    brazoLibre: azar.ponderado([['abajo', 58], ['cintura', 27], ['bolsillo', 15]]),
    angulos: { 1: redondear(azar.entre(5, 17)), '-1': redondear(azar.entre(5, 17)) },
    saludo: { codo: redondear(azar.entre(40, 62)), antebrazo: v(2, 24), mano: v(-16, 16) },
    hombros: v(-2.8, 2.8),
    columna: v(-0.008, 0.008, 4),
    codos: { 1: v(-4, 12), '-1': v(-4, 12) },
    munecas: { 1: v(-14, 14), '-1': v(-14, 14) },
    cinturaCodo: redondear(1 + (azar.entre(0.85, 1.2) - 1) * k, 2),
    dedos: redondear(1 + (azar.entre(0.8, 1.25) - 1) * k, 2),
  };
}

/**
 * Poses por edad. 'infantil': de pie sin cargar el peso en una pierna, los pies más abiertos, los brazos separados del
 * cuerpo y la cabeza más movida. 'mayor': carga el peso en una pierna, pies más juntos, brazos más pegados al cuerpo y
 * a veces una mano sobre el pecho.
 */
function poseSegunEdad(azar, k, perfil) {
  const v = (a, b, d = 1) => redondear(azar.entre(a, b) * k, d);
  const nino = perfil === 'infantil';
  return {
    modo: 'casual',
    cabeza: v(nino ? -10 : -4, nino ? 10 : 4),
    inclinacion: v(-1.4, 1.4, 2),
    carga: nino ? azar.ponderado([[-1, 1], [1, 1], [0, 6]]) : azar.ponderado([[-1, 3], [1, 3], [0, 1]]),
    abre: redondear(nino ? azar.entre(1.15, 1.7) : azar.entre(0.9, 1.15), 2),
    giro: redondear(azar.entre(nino ? 8 : 5, nino ? 24 : 14)),
    brazoLibre: nino ? azar.ponderado([['abajo', 90], ['cintura', 10]]) : azar.ponderado([['abajo', 50], ['pecho', 20], ['bolsillo', 10], ['cintura', 20]]),
    angulos: nino ? { 1: redondear(azar.entre(10, 24)), '-1': redondear(azar.entre(10, 24)) } : { 1: redondear(azar.entre(3, 10)), '-1': redondear(azar.entre(3, 10)) },
    saludo: { codo: redondear(azar.entre(40, 62)), antebrazo: v(2, 24), mano: v(-16, 16) },
    hombros: v(nino ? -3.5 : -2, nino ? 3.5 : 2),
    columna: v(-0.008, 0.008, 4),
    codos: { 1: v(nino ? 0 : 4, nino ? 18 : 16), '-1': v(nino ? 0 : 4, nino ? 18 : 16) },
    munecas: { 1: v(-14, 14), '-1': v(-14, 14) },
    cinturaCodo: redondear(1 + (azar.entre(0.85, 1.2) - 1) * k, 2),
    dedos: redondear(1 + (azar.entre(0.8, 1.25) - 1) * k, 2),
  };
}

/** Completa una pose parcial con la rígida; sin pose, la rígida. */
export function normalizarPose(spec) {
  if (!spec || spec === 'firme') return POSE_FIRME;
  const o = typeof spec === 'object' ? spec : {};
  const porLado = (v, por) => ({ 1: v?.[1] ?? por, '-1': v?.['-1'] ?? por });
  return {
    ...POSE_FIRME, ...o,
    angulos: o.angulos ? porLado(o.angulos, 8) : null,
    codos: porLado(o.codos, 0),
    munecas: porLado(o.munecas, 0),
    saludo: { ...POSE_FIRME.saludo, ...(o.saludo ?? {}) },
  };
}
