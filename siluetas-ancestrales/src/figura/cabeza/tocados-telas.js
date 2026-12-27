// Telas envueltas o sueltas: turbante, capucha, velo, pañuelo…
import { oscurecer } from '../../nucleo/color.js';
import { suavizar } from '../../nucleo/trazos.js';
import { S, casquete, raya, soloFrente } from './formas.js';

export const TELAS = {
  turbante: (G, k) => {
    const caps = [];
    for (let i = 0; i < 5; i++) caps.push(S(suavizar([G.P(-1.15 + i * 0.02, 0.28 - i * 0.12), G.P(-0.5, 0.08 - i * 0.13), G.P(0.5, 0.08 - i * 0.13), G.P(1.15 - i * 0.02, 0.28 - i * 0.12), G.P(0.5, 0.22 - i * 0.12), G.P(-0.5, 0.22 - i * 0.12)]), i % 2 ? k.secundario : k.principal, { stroke: oscurecer(k.principal, 0.3), sw: 1 }));
    return { atras: [], frente: [S(G.E([[0, -0.6], [0.9, -0.5], [1.3, -0.1], [1.25, 0.3], [0, 0.3]]), k.principal), ...caps.reverse()] };
  },
  capucha: (G, k) => ({
    atras: [S(G.E([[0, -0.4], [0.9, -0.3], [1.5, 0.3], [1.55, 1.1], [1.7, 1.6], [0, 1.7]]), k.principal)],
    frente: [S(suavizar([G.P(-1.55, 1.3), G.P(-1.4, 0.2), G.P(-0.9, -0.3), G.P(0, -0.42), G.P(0.9, -0.3), G.P(1.4, 0.2), G.P(1.55, 1.3), G.P(1.2, 0.6), G.P(1.1, 0.2), G.P(0.6, 0.0), G.P(0, -0.02), G.P(-0.6, 0.0), G.P(-1.1, 0.2), G.P(-1.2, 0.6)]), k.principal)],
  }),
  velo: (G, k) => ({
    atras: [S(G.E([[0, -0.2], [0.9, -0.1], [1.4, 0.4], [1.6, 1.6], [1.8, 2.6], [0, 2.7]]), k.principal, { op: 0.96 })],
    frente: [S(suavizar([G.P(-1.2, 0.5), G.P(-1.05, 0.0), G.P(-0.5, -0.17), G.P(0, -0.2), G.P(0.5, -0.17), G.P(1.05, 0.0), G.P(1.2, 0.5), G.P(1.0, 0.25), G.P(0.6, 0.12), G.P(0, 0.1), G.P(-0.6, 0.12), G.P(-1.0, 0.25)]), k.principal),
      raya(G, [[-1.4, 2.5], [-1.1, 1.0], [-1.05, 0.6]], { stroke: k.secundario, sw: 2, op: 0.6 })],
  }),
  panuelo: soloFrente((G, k) => [
    S(G.E([[0, -0.15], [0.9, -0.08], [1.15, 0.3], [1.1, 0.6], [0.95, 0.5], [0.8, 0.25], [0.45, 0.14], [0, 0.12]]), k.principal),
    raya(G, [[-1.0, 0.18], [-0.4, 0.04], [0.4, 0.04], [1.0, 0.18]], { stroke: k.secundario, sw: 3, op: 0.6 })]),
  nemes: (G, k) => ({
    atras: [S(G.E([[0, -0.1], [0.95, 0.0], [1.1, 0.6], [1.0, 1.5], [0.72, 1.5], [0, 1.45]]), k.principal)],
    frente: [S(casquete(G, { vol: 0.1, frente: 0.14, lat: 0.5, ancho: 0.1 }), k.principal),
      ...[0, 1, 2].map((i) => raya(G, [[-1.05, 0.05 + i * 0.1], [0, -0.1 + i * 0.1], [1.05, 0.05 + i * 0.1]], { stroke: k.secundario, sw: 3, op: 0.9 }))],
  }),
  kufiya: (G, k) => ({
    atras: [S(G.E([[0, -0.3], [0.95, -0.2], [1.35, 0.5], [1.42, 1.35], [0, 1.45]]), k.principal)],
    frente: [S(G.E([[0, -0.34], [0.9, -0.26], [1.25, 0.1], [1.12, 0.32], [0.85, 0.2], [0, 0.2]]), k.principal),
      raya(G, [[-1.12, 0.22], [-0.5, 0.06], [0.5, 0.06], [1.12, 0.22]], { stroke: k.detalle, sw: G.headH * 0.06, cap: 'round' }),
      raya(G, [[-1.2, 0.5], [-1.3, 1.2]], { stroke: k.secundario, sw: 2, op: 0.8 })],
  }),
  gele: soloFrente((G, k) => [
    S(G.E([[0, -0.85], [0.9, -0.78], [1.55, -0.3], [1.6, 0.15], [1.1, 0.24], [0, 0.22]]), k.principal),
    raya(G, [[-1.2, 0.0], [-0.3, -0.5], [0.5, -0.65], [1.2, -0.2]], { stroke: oscurecer(k.principal, 0.3), sw: 1.6, op: 0.7 }),
    raya(G, [[-1.3, 0.1], [-0.2, -0.3], [0.9, -0.4]], { stroke: oscurecer(k.principal, 0.3), sw: 1.6, op: 0.7 })]),
};
