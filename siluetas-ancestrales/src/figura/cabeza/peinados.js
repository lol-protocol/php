// Peinados: funciones (geometría de la cabeza, color) → formas de detrás y de delante de la cabeza.

import { oscurecer } from '../../nucleo/color.js';
import { suavizar } from '../../nucleo/trazos.js';
import { S, casquete, raya, soloFrente } from './formas.js';

function mechonesLado(G, s, { largo = 1.9, ancho = 0.32, salida = 1.08, onda = 0.04 } = {}) {
  const pts = [
    G.P(s * (0.96), 0.14), G.P(s * (salida + 0.05), 0.45), G.P(s * (salida + onda), 0.9),
    G.P(s * (salida - 0.05 + onda), largo * 0.8), G.P(s * (salida - ancho), largo),
    G.P(s * (0.62), largo * 0.8), G.P(s * 0.9, 0.55),
  ];
  return suavizar(pts, true);
}

/** Un mechón a cada lado de la cara. */
const mechones = (G, color, forma) => [1, -1].map((s) => S(mechonesLado(G, s, forma), color));

function rastas(G, color, { n = 9, largo = 1.7 } = {}) {
  const out = [];
  for (let i = 0; i < n; i++) {
    const t = (i / (n - 1)) * 2 - 1;
    const x0 = t * 0.95, x1 = t * 1.15 + (t < 0 ? -0.05 : 0.05);
    const y0 = 0.1 + Math.abs(t) * 0.1;
    const pts = [G.P(x0, y0), G.P(x1, 0.5), G.P(x1 * 1.04 + (i % 2 ? 0.03 : -0.03), (0.5 + largo) / 2), G.P(x1 * 0.95, largo + (i % 3) * 0.05)];
    out.push(S(suavizar(pts, false), 'none', { stroke: color, sw: Math.max(2, G.hw * 0.13), cap: 'round' }));
  }
  return out;
}

/** Por dónde pasa la trenza que rodea la cabeza. */
const TRENZA = [[-1.0, 0.2], [-0.6, 0.03], [0, -0.02], [0.6, 0.03], [1.0, 0.2]];

export const PEINADOS = {
  calvo: () => ({ atras: [], frente: [] }),
  rapado: soloFrente((G, c) => [S(casquete(G, { vol: 0.012, frente: 0.15, lat: 0.3 }), c, { op: 0.42 })]),
  corto: soloFrente((G, c) => [S(casquete(G, { vol: 0.05 }), c)]),
  'corto-raya': soloFrente((G, c) => [S(casquete(G, { vol: 0.07, frente: 0.19 }), c),
      raya(G, [[-0.5, 0.02], [-0.35, 0.1], [-0.2, 0.19]], { stroke: oscurecer(c, 0.45), sw: 1.8, op: 0.8, cap: 'round' })]),
  flequillo: (G, c) => ({
    atras: [S(G.E([[0, -0.08], [0.9, 0.0], [1.12, 0.3], [1.1, 0.5], [0.9, 0.6], [0, 0.6]]), c)],
    frente: [S(G.E([[0, -0.08], [0.6, -0.06], [1.0, 0.08], [1.08, 0.3], [1.05, 0.44], [0.85, 0.36], [0.6, 0.26], [0, 0.25]]), c)],
  }),
  romano: soloFrente((G, c) => [S(G.E([[0, -0.07], [0.6, -0.05], [1.0, 0.1], [1.05, 0.3], [0.95, 0.36], [0.8, 0.22], [0.5, 0.2], [0.2, 0.17], [0, 0.2]]), c)]),
  'melena-media': (G, c) => ({
    atras: [...mechones(G, c, { largo: 1.15, ancho: 0.3 }), S(G.E([[0, 0], [1, 0.4], [0.9, 1.0], [0, 1.05]]), c)],
    frente: [S(casquete(G, { vol: 0.08, frente: 0.2, lat: 0.4 }), c)],
  }),
  'largo-liso': (G, c) => ({
    atras: [S(G.E([[0, -0.05], [0.95, 0.0], [1.15, 0.5], [1.22, 1.3], [1.2, 2.0], [0, 2.05]]), c)],
    frente: [S(casquete(G, { vol: 0.07, frente: 0.2, lat: 0.42 }), c),
      ...mechones(G, c, { largo: 2.0, ancho: 0.42, salida: 1.03 })],
  }),
  'largo-ondulado': (G, c) => ({
    atras: [S(G.E([[0, -0.05], [0.95, 0.0], [1.2, 0.5], [1.33, 1.3], [1.28, 2.1], [0.6, 2.28], [0, 2.2]]), c)],
    frente: [S(casquete(G, { vol: 0.09, frente: 0.2, lat: 0.42 }), c),
      ...mechones(G, c, { largo: 2.05, ancho: 0.5, salida: 1.1, onda: 0.12 })],
  }),
  bob: (G, c) => ({
    atras: [S(G.E([[0, -0.05], [0.95, 0.0], [1.15, 0.4], [1.17, 0.9], [0.9, 1.08], [0, 1.1]]), c)],
    frente: [S(casquete(G, { vol: 0.07, frente: 0.2, lat: 0.45 }), c),
      ...mechones(G, c, { largo: 1.02, ancho: 0.35, salida: 1.06 })],
  }),
  'trenza-una': (G, c) => {
    const [x, y] = G.P(0.95, 0.9);
    const seg = [];
    for (let i = 0; i < 9; i++) seg.push(S(suavizar([[x, y + i * G.headH * 0.2 + G.headH * 0.55], [x + G.hw * 0.16, y + i * G.headH * 0.2 + G.headH * 0.65], [x, y + i * G.headH * 0.2 + G.headH * 0.75], [x - G.hw * 0.16, y + i * G.headH * 0.2 + G.headH * 0.65]]), c, { stroke: oscurecer(c, 0.35), sw: 1 }));
    return { atras: [], frente: [S(casquete(G, { vol: 0.06, frente: 0.2, lat: 0.45 }), c), ...seg] };
  },
  'trenzas-dos': (G, c) => {
    const seg = [];
    for (const s of [-1, 1]) {
      const [x, y] = G.P(s * 1.12, 0.8);
      for (let i = 0; i < 10; i++) {
        const yy = y + i * G.headH * 0.2;
        seg.push(S(suavizar([[x, yy], [x + G.hw * 0.16, yy + G.headH * 0.1], [x, yy + G.headH * 0.22], [x - G.hw * 0.16, yy + G.headH * 0.1]]), c, { stroke: oscurecer(c, 0.35), sw: 1 }));
      }
    }
    return { atras: [], frente: [S(casquete(G, { vol: 0.07, frente: 0.2, lat: 0.5 }), c), ...mechones(G, c, { largo: 0.85, ancho: 0.2, salida: 1.05 }), ...seg] };
  },
  'mono-alto': (G, c) => ({
    atras: [S(G.C(0, -0.2, 0.34, 0.2), c)],
    frente: [S(casquete(G, { vol: 0.05, frente: 0.15, lat: 0.3 }), c)],
  }),
  'mono-chonmage': (G, c) => ({
    atras: [S(suavizar([G.P(-0.1, -0.02), G.P(0.5, -0.18), G.P(0.75, -0.3), G.P(0.45, -0.25), G.P(0.1, -0.08)]), c)],
    frente: [S(casquete(G, { vol: 0.02, frente: 0.1, lat: 0.3 }), c)],
  }),
  recogido: (G, c) => ({
    atras: [S(G.C(0, -0.1, 0.45, 0.2), c)],
    frente: [S(casquete(G, { vol: 0.09, frente: 0.19, lat: 0.5, ancho: 0.04 }), c)],
  }),
  afro: (G, c) => ({
    atras: [S(G.E([[0, -0.55], [0.8, -0.45], [1.5, -0.05], [1.65, 0.4], [1.45, 0.8], [0, 0.75]]), c)],
    frente: [S(G.E([[0, -0.46], [0.75, -0.38], [1.3, -0.04], [1.35, 0.32], [1.1, 0.35], [0.95, 0.15], [0.6, 0.0], [0, 0.0]]), c)],
  }),
  rizos: (G, c) => {
    const bolas = [];
    const pos = [[0, -0.1, 0.4], [-0.55, -0.02, 0.38], [0.55, -0.02, 0.38], [-0.95, 0.12, 0.34], [0.95, 0.12, 0.34], [-1.12, 0.38, 0.28], [1.12, 0.38, 0.28], [-0.3, 0.12, 0.3], [0.3, 0.12, 0.3]];
    for (const [x, y, r] of pos) bolas.push(S(G.C(x, y, r * 0.55, r * 0.5), c));
    return { atras: [S(casquete(G, { vol: 0.12, frente: 0.14, lat: 0.45, ancho: 0.1 }), c)], frente: bolas };
  },
  rastas: soloFrente((G, c) => [S(casquete(G, { vol: 0.06, frente: 0.15, lat: 0.35 }), c), ...rastas(G, c)]),
  'corona-trenzas': soloFrente((G, c) => [S(casquete(G, { vol: 0.05, frente: 0.19, lat: 0.35 }), c),
      raya(G, TRENZA, { stroke: c, sw: G.headH * 0.14, cap: 'round' }),
      raya(G, TRENZA, { stroke: oscurecer(c, 0.3), sw: 1, dash: '3 5', cap: 'round' })]),
  coletas: (G, c) => {
    const bolsa = (s) => { const [x, y] = G.P(s * 1.3, 0.55); return S(suavizar([[x, y - G.headH * 0.12], [x + s * G.hw * 0.3, y + G.headH * 0.35], [x + s * G.hw * 0.12, y + G.headH * 1.05], [x - s * G.hw * 0.2, y + G.headH * 0.5]]), c); };
    return { atras: [], frente: [S(casquete(G, { vol: 0.06, frente: 0.19, lat: 0.4 }), c), bolsa(1), bolsa(-1)] };
  },
  tonsura: soloFrente((G, c) => [S(G.E([[0, 0.12], [0.8, 0.11], [1.04, 0.3], [1.0, 0.4], [0.82, 0.3], [0.6, 0.16], [0.0, 0.14]]), c)]),
  'peluca-egipcia': (G, c) => ({
    atras: [S(G.E([[0, -0.06], [0.95, 0.0], [1.22, 0.4], [1.28, 1.2], [1.3, 1.5], [0, 1.55]]), c)],
    frente: [S(casquete(G, { vol: 0.08, frente: 0.2, lat: 0.4 }), c),
      ...mechones(G, c, { largo: 1.5, ancho: 0.45, salida: 1.12 })],
  }),
  'peluca-barroca': (G, c) => {
    const rizos = [];
    for (const s of [-1, 1]) for (let i = 0; i < 5; i++) rizos.push(S(G.C(s * (1.15 + (i % 2) * 0.08), 0.35 + i * 0.28, 0.3, 0.17), c, { stroke: oscurecer(c, 0.25), sw: 1 }));
    return { atras: [S(G.E([[0, -0.1], [1, 0], [1.45, 0.8], [1.5, 1.7], [0, 1.8]]), c)], frente: [S(casquete(G, { vol: 0.14, frente: 0.15, lat: 0.4, ancho: 0.06 }), c), ...rizos] };
  },
  'trenzas-pegadas': (G, c) => {
    const rayas = [];
    for (let i = -3; i <= 3; i++) rayas.push(raya(G, [[i * 0.26, 0.17 - Math.abs(i) * 0.015], [i * 0.3, -0.02], [i * 0.42, -0.1]], { stroke: oscurecer(c, 0.5), sw: 1.6, op: 0.85, cap: 'round' }));
    return { atras: [], frente: [S(casquete(G, { vol: 0.07, frente: 0.15, lat: 0.4 }), c), ...rayas] };
  },
  'monos-laterales': (G, c) => ({
    atras: [S(G.C(-0.95, -0.08, 0.3, 0.24), c), S(G.C(0.95, -0.08, 0.3, 0.24), c)],
    frente: [S(casquete(G, { vol: 0.05, frente: 0.18, lat: 0.36 }), c)],
  }),
  ondas: (G, c) => {
    const o = [];
    // Ondas solo sobre el pelo: en los lados (fuera de la cara) y arriba.
    for (const s of [-1, 1]) for (let i = 0; i < 3; i++) o.push(raya(G, [[s * 1.02, 0.34 + i * 0.17], [s * 1.15, 0.42 + i * 0.17], [s * 1.04, 0.5 + i * 0.17]], { stroke: oscurecer(c, 0.35), sw: 1.5, op: 0.8, cap: 'round' }));
    o.push(raya(G, [[-0.7, 0.03], [-0.4, 0.1], [-0.1, 0.05]], { stroke: oscurecer(c, 0.35), sw: 1.4, op: 0.7, cap: 'round' }));
    o.push(raya(G, [[0.1, 0.05], [0.4, 0.1], [0.7, 0.03]], { stroke: oscurecer(c, 0.35), sw: 1.4, op: 0.7, cap: 'round' }));
    return { atras: [S(G.E([[0, -0.05], [0.95, 0.0], [1.14, 0.4], [1.16, 0.85], [0.8, 0.95], [0, 0.95]]), c)], frente: [S(casquete(G, { vol: 0.08, frente: 0.17, lat: 0.5, ancho: 0.04 }), c), ...o] };
  },
};

export const PEINADOS_ID = Object.keys(PEINADOS);
