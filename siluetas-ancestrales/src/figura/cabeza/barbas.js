// Barbas y bigotes: funciones (geometría de la cabeza, color) → formas.

import { oscurecer } from '../../nucleo/color.js';
import { suavizar } from '../../nucleo/trazos.js';
import { S } from './peinados.js';

export const BARBAS = {
  ninguna: () => [],
  bigote: (G, c) => [S(suavizar([G.P(-0.42, 0.74), G.P(-0.15, 0.7), G.P(0, 0.72), G.P(0.15, 0.7), G.P(0.42, 0.74), G.P(0.2, 0.775), G.P(0, 0.755), G.P(-0.2, 0.775)]), c)],
  perilla: (G, c) => [S(G.E([[0, 0.83], [0.2, 0.84], [0.28, 0.93], [0.15, 1.04], [0, 1.08]]), c)],
  candado: (G, c) => [S(suavizar([G.P(-0.4, 0.74), G.P(0, 0.71), G.P(0.4, 0.74), G.P(0.3, 0.8), G.P(0, 0.77), G.P(-0.3, 0.8)]), c), S(G.E([[0, 0.83], [0.2, 0.84], [0.28, 0.93], [0.15, 1.04], [0, 1.08]]), c)],
  patillas: (G, c) => [1, -1].map((s) => S(suavizar([G.P(s * 0.97, 0.25), G.P(s * 0.9, 0.5), G.P(s * 0.8, 0.7), G.P(s * 0.7, 0.68), G.P(s * 0.86, 0.45), G.P(s * 0.88, 0.25)]), c)),
  'barba-corta': (G, c) => [S(G.E([[0, 0.7], [0.55, 0.66], [0.9, 0.52], [0.97, 0.55], [0.9, 0.7], [0.72, 0.86], [0.42, 1.0], [0, 1.03]]).replace(/^/, ''), c),
    S(suavizar([G.P(-0.35, 0.745), G.P(0, 0.72), G.P(0.35, 0.745)], false), 'none', { stroke: oscurecer(c, 0.2), sw: 1.5, op: 0.5, cap: 'round' })],
  'barba-larga': (G, c) => [S(G.E([[0, 0.66], [0.5, 0.62], [0.92, 0.5], [1.0, 0.6], [0.95, 0.85], [0.8, 1.2], [0.5, 1.65], [0, 1.9]]), c)],
  'barba-completa': (G, c) => [S(G.E([[0, 0.68], [0.55, 0.64], [0.92, 0.5], [1.0, 0.6], [0.94, 0.85], [0.7, 1.12], [0.35, 1.3], [0, 1.35]]), c)],
};

export const BARBAS_ID = Object.keys(BARBAS);
