// Tocados.
import { oscurecer } from '../../nucleo/color.js';
import { suavizar } from '../../nucleo/trazos.js';
import { S, casquete, raya, soloFrente } from './formas.js';

const ala = (G, rx, y, ry = 0.08) => G.C(0, y, rx, ry);

export const TOCADOS = {
  ninguno: () => ({ atras: [], frente: [] }),
  'sombrero-ala-ancha': soloFrente((G, k) => [
    S(ala(G, 1.9, 0.14, 0.13), k.principal), S(G.E([[0, -0.46], [0.7, -0.44], [0.95, 0.04], [0.97, 0.14], [0, 0.17]]), k.principal),
    S(G.E([[0, 0.05], [0.96, 0.03], [0.98, 0.14], [0, 0.16]]), k.secundario) ]),
  'sombrero-copa': soloFrente((G, k) => [
    S(ala(G, 1.35, 0.1, 0.07), k.principal), S(G.E([[0, -0.85], [0.78, -0.85], [0.84, 0.1], [0, 0.12]]), k.principal),
    S(G.E([[0, -0.06], [0.84, -0.04], [0.86, 0.08], [0, 0.1]]), k.secundario) ]),
  bombin: soloFrente((G, k) => [
    S(ala(G, 1.25, 0.1, 0.08), k.principal), S(G.E([[0, -0.46], [0.7, -0.4], [0.9, -0.1], [0.92, 0.09], [0, 0.11]]), k.principal),
    S(G.E([[0, 0.0], [0.91, 0.0], [0.92, 0.09], [0, 0.11]]), k.secundario) ]),
  boina: soloFrente((G, k) => [
    S(G.E([[0, -0.3], [0.8, -0.28], [1.3, -0.05], [1.2, 0.17], [0.7, 0.17], [0, 0.15]]), k.principal),
    S(G.C(0, -0.3, 0.08, 0.03), k.secundario)]),
  'gorra-plana': soloFrente((G, k) => [
    S(G.E([[0, -0.2], [0.8, -0.2], [1.25, 0.0], [1.2, 0.18], [0, 0.14]]), k.principal),
    S(G.E([[0, 0.1], [0.9, 0.12], [0.95, 0.2], [0, 0.18]]), k.secundario)]),
  turbante: (G, k) => {
    const caps = [];
    for (let i = 0; i < 5; i++) caps.push(S(suavizar([G.P(-1.15 + i * 0.02, 0.28 - i * 0.12), G.P(-0.5, 0.08 - i * 0.13), G.P(0.5, 0.08 - i * 0.13), G.P(1.15 - i * 0.02, 0.28 - i * 0.12), G.P(0.5, 0.22 - i * 0.12), G.P(-0.5, 0.22 - i * 0.12)]), i % 2 ? k.secundario : k.principal, { stroke: oscurecer(k.principal, 0.3), sw: 1 }));
    return { atras: [], frente: [S(G.E([[0, -0.6], [0.9, -0.5], [1.3, -0.1], [1.25, 0.3], [0, 0.3]]), k.principal), ...caps.reverse()] };
  },
  fez: soloFrente((G, k) => [S(G.E([[0, -0.5], [0.62, -0.48], [0.78, 0.15], [0, 0.17]]), k.principal), raya(G, [[0, -0.5], [0.3, -0.35], [0.5, 0.0]], { stroke: k.detalle, sw: 3, cap: 'round' })]),
  kufi: soloFrente((G, k) => [S(G.E([[0, -0.15], [0.7, -0.1], [1.0, 0.1], [0.96, 0.2], [0, 0.17]]), k.principal)]),
  'gorro-lana': soloFrente((G, k) => [
    S(G.E([[0, -0.45], [0.5, -0.4], [1.0, -0.05], [1.1, 0.22], [0, 0.22]]), k.principal),
    ...[1, -1].map((s) => S(suavizar([G.P(s * 1.0, 0.25), G.P(s * 1.1, 0.55), G.P(s * 1.0, 0.95), G.P(s * 0.88, 0.58)]), k.principal)),
    S(G.E([[0, 0.1], [1.06, 0.1], [1.1, 0.24], [0, 0.26]]), k.secundario),
    S(G.C(0, -0.48, 0.08, 0.06), k.detalle)]),
  'gorro-frigio': soloFrente((G, k) => [S(suavizar([G.P(-1.05, 0.25), G.P(-0.9, -0.15), G.P(-0.2, -0.45), G.P(0.5, -0.6), G.P(0.7, -0.45), G.P(0.35, -0.3), G.P(0.95, -0.1), G.P(1.05, 0.25), G.P(0, 0.2)]), k.principal)]),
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
  corona: (G, k) => {
    const pts = [];
    for (let i = 0; i < 5; i++) { const x = -0.8 + i * 0.4; pts.push(G.P(x, -0.3), G.P(x + 0.2, -0.05)); }
    return { atras: [], frente: [S(suavizar([G.P(-0.9, 0.12), ...pts, G.P(0.9, 0.12), G.P(0.9, 0.12), G.P(0.6, 0.15), G.P(0, 0.16), G.P(-0.6, 0.15)].map((p, i, a) => (i > 0 && i < a.length - 4 ? [p[0], p[1], true] : p))), k.principal, { stroke: oscurecer(k.principal, 0.35), sw: 1 }),
      S(G.C(0, -0.02, 0.07, 0.05), k.detalle)] };
  },
  diadema: soloFrente((G, k) => [raya(G, [[-1.0, 0.24], [-0.5, 0.1], [0, 0.07], [0.5, 0.1], [1.0, 0.24]], { stroke: k.principal, sw: G.headH * 0.06, cap: 'round' }), S(G.C(0, 0.07, 0.07, 0.04), k.detalle)]),
  'tocado-plumas': (G, k) => {
    const f = [];
    for (let i = 0; i < 13; i++) {
      const t = (i / 12) * 2 - 1, ang = t * 1.15;
      const [bx, by] = G.P(t * 0.7, 0.04);
      const L = G.headH * (1.0 + 0.2 * Math.cos(t * 1.4));
      const ex = bx + Math.sin(ang) * L, ey = by - Math.cos(ang) * L;
      f.push(S(suavizar([[bx, by], [(bx + ex) / 2 + 6 * Math.cos(ang), (by + ey) / 2 + 6 * Math.sin(ang)], [ex, ey], [(bx + ex) / 2 - 6 * Math.cos(ang), (by + ey) / 2 - 6 * Math.sin(ang)]]), i % 2 ? k.secundario : k.principal, { stroke: oscurecer(k.principal, 0.3), sw: 1 }));
    }
    return { atras: f, frente: [S(suavizar([G.P(-1.05, 0.2), G.P(-0.5, 0.05), G.P(0.5, 0.05), G.P(1.05, 0.2), G.P(0.5, 0.14), G.P(-0.5, 0.14)]), k.detalle)] };
  },
  'casco-romano': (G, k) => ({
    atras: [S(suavizar([G.P(-0.05, -0.5), G.P(0, -0.7), G.P(0.05, -0.5)]), k.secundario), S(G.E([[0, -0.62], [0.12, -0.6], [0.14, -0.3], [0, -0.28]]), k.secundario)],
    frente: [S(G.E([[0, -0.22], [0.6, -0.2], [1.0, 0.0], [1.12, 0.4], [1.05, 0.7], [0.95, 0.55], [0.85, 0.2], [0, 0.18]]), k.principal),
      S(G.E([[0, 0.1], [0.95, 0.1], [0.97, 0.18], [0, 0.2]]), k.detalle)],
  }),
  'casco-nasal': soloFrente((G, k) => [
    S(G.E([[0, -0.3], [0.6, -0.26], [1.0, 0.0], [1.06, 0.3], [0.98, 0.4], [0.82, 0.22], [0, 0.2]]), k.principal),
    S(G.E([[0, 0.12], [0.06, 0.12], [0.1, 0.6], [0, 0.66]]), k.principal)]),
  'sombrero-conico': soloFrente((G, k) => [
    S(suavizar([G.P(-1.9, 0.25), G.P(-0.5, -0.1), G.P(0, -0.85), G.P(0.5, -0.1), G.P(1.9, 0.25), G.P(0, 0.1)]), k.principal, { stroke: oscurecer(k.principal, 0.3), sw: 1 }),
    raya(G, [[-0.7, 0.03], [0, 0.12], [0.7, 0.03]], { stroke: k.secundario, sw: 2 })]),
  tricornio: soloFrente((G, k) => [
    S(suavizar([G.P(-1.8, 0.05), G.P(-0.9, -0.35), G.P(0, -0.1), G.P(0.9, -0.35), G.P(1.8, 0.05), G.P(1.0, 0.15), G.P(0, 0.16), G.P(-1.0, 0.15)].map((p, i) => (i === 0 || i === 4 || i === 2 ? [p[0], p[1], true] : p))), k.principal),
    raya(G, [[-1.7, 0.06], [-0.9, -0.34], [0, -0.09], [0.9, -0.34], [1.7, 0.06]], { stroke: k.detalle, sw: 2 })]),
  bicornio: soloFrente((G, k) => [
    S(suavizar([[...G.P(-2.0, 0.0), true], G.P(-1.0, -0.6), G.P(0, -0.7), G.P(1.0, -0.6), [...G.P(2.0, 0.0), true], G.P(1.0, 0.1), G.P(0, 0.14), G.P(-1.0, 0.1)]), k.principal),
    raya(G, [[-1.85, 0.0], [-1.0, -0.55], [0, -0.64], [1.0, -0.55], [1.85, 0.0]], { stroke: k.detalle, sw: 2.5 })]),
  chupalla: soloFrente((G, k) => [
    S(ala(G, 1.8, 0.14, 0.12), k.principal, { stroke: oscurecer(k.principal, 0.25), sw: 1 }),
    S(G.E([[0, -0.38], [0.68, -0.36], [0.82, 0.04], [0.85, 0.14], [0, 0.17]]), k.principal),
    S(G.E([[0, 0.02], [0.84, 0.03], [0.86, 0.13], [0, 0.16]]), k.secundario)]),
  'sombrero-bombin-andino': soloFrente((G, k) => [
    S(suavizar([G.P(-0.82, 0.1), G.P(-0.78, -0.2), G.P(0, -0.34), G.P(0.78, -0.2), G.P(0.82, 0.1), G.P(0, 0.14)]), k.principal),
    S(G.E([[0, 0.02], [0.82, 0.02], [0.82, 0.1], [0, 0.14]]), k.secundario)]),
  birrete: soloFrente((G, k) => [
    S(G.E([[0, -0.15], [0.86, -0.1], [0.98, 0.15], [0, 0.18]]), k.principal),
    S(G.C(0, -0.17, 0.07, 0.05), k.detalle)]),
  kokoshnik: soloFrente((G, k) => [
    S(suavizar([G.P(-1.0, 0.25), G.P(-0.8, -0.1), G.P(-0.35, -0.38), G.P(0, -0.42), G.P(0.35, -0.38), G.P(0.8, -0.1), G.P(1.0, 0.25), G.P(0.5, 0.2), G.P(0, 0.18), G.P(-0.5, 0.2)]), k.principal, { stroke: k.detalle, sw: 2 }),
    ...[-0.5, 0, 0.5].map((x) => S(G.C(x, x ? -0.12 : -0.2, 0.07, 0.05), k.detalle))]),
  nemes: (G, k) => ({
    atras: [S(G.E([[0, -0.1], [0.95, 0.0], [1.1, 0.6], [1.0, 1.5], [0.72, 1.5], [0, 1.45]]), k.principal)],
    frente: [S(casquete(G, { vol: 0.1, frente: 0.14, lat: 0.5, ancho: 0.1 }), k.principal),
      ...[0, 1, 2].map((i) => raya(G, [[-1.05, 0.05 + i * 0.1], [0, -0.1 + i * 0.1], [1.05, 0.05 + i * 0.1]], { stroke: k.secundario, sw: 3, op: 0.9 }))],
  }),
  trarilonko: soloFrente((G, k) => [
    raya(G, [[-1.02, 0.28], [-0.5, 0.08], [0, 0.05], [0.5, 0.08], [1.02, 0.28]], { stroke: k.principal, sw: G.headH * 0.08, cap: 'round' }),
    ...[-0.8, -0.4, 0, 0.4, 0.8].map((x) => S(G.C(x, 0.15 + Math.abs(x) * 0.12, 0.07, 0.07), k.secundario, { stroke: oscurecer(k.secundario, 0.3), sw: 0.8 }))]),
  ushanka: (G, k) => {
    const gorro = G.E([[0, -0.4], [0.7, -0.35], [1.2, 0.0], [1.28, 0.3], [1.1, 0.55], [1.0, 0.1], [0.9, 0.2], [0, 0.2]]);
    return { atras: [], frente: [S(gorro, k.principal), S(gorro, k.secundario, { op: 0.55 })] };
  },
  kufiya: (G, k) => ({
    atras: [S(G.E([[0, -0.3], [0.95, -0.2], [1.35, 0.5], [1.42, 1.35], [0, 1.45]]), k.principal)],
    frente: [S(G.E([[0, -0.34], [0.9, -0.26], [1.25, 0.1], [1.12, 0.32], [0.85, 0.2], [0, 0.2]]), k.principal),
      raya(G, [[-1.12, 0.22], [-0.5, 0.06], [0.5, 0.06], [1.12, 0.22]], { stroke: k.detalle, sw: G.headH * 0.06, cap: 'round' }),
      raya(G, [[-1.2, 0.5], [-1.3, 1.2]], { stroke: k.secundario, sw: 2, op: 0.8 })],
  }),
  'gorro-mongol': soloFrente((G, k) => [
    S(G.E([[0, -0.52], [0.6, -0.46], [0.96, -0.04], [0, 0.04]]), k.principal),
    S(G.E([[0, -0.05], [1.2, 0.0], [1.38, 0.26], [0.95, 0.22], [0, 0.18]]), k.secundario),
    S(G.C(0, -0.55, 0.08, 0.06), k.detalle)]),
  kalpak: soloFrente((G, k) => [
    S(G.E([[0, -0.82], [0.8, -0.8], [0.9, 0.1], [0, 0.14]]), k.principal),
    S(G.E([[0, -0.84], [0.82, -0.82], [0.8, -0.6], [0, -0.58]]), k.secundario),
    S(G.E([[0, 0.0], [0.92, 0.0], [0.93, 0.13], [0, 0.15]]), k.secundario, { op: 0.8 })]),
  'corona-flores': (G, k) => {
    const f = [];
    for (let i = 0; i < 9; i++) {
      const a = Math.PI * (0.05 + (i / 8) * 0.9), x = -Math.cos(a) * 1.0, y = 0.2 - Math.sin(a) * 0.3;
      f.push(S(G.C(x, y, 0.13, 0.1), i % 2 ? k.secundario : k.detalle, { stroke: oscurecer(k.principal, 0.2), sw: 0.8 }));
    }
    return { atras: [], frente: [raya(G, [[-1.02, 0.28], [-0.6, -0.02], [0, -0.12], [0.6, -0.02], [1.02, 0.28]], { stroke: k.principal, sw: 4, cap: 'round' }), ...f] };
  },
  gele: soloFrente((G, k) => [
    S(G.E([[0, -0.85], [0.9, -0.78], [1.55, -0.3], [1.6, 0.15], [1.1, 0.24], [0, 0.22]]), k.principal),
    raya(G, [[-1.2, 0.0], [-0.3, -0.5], [0.5, -0.65], [1.2, -0.2]], { stroke: oscurecer(k.principal, 0.3), sw: 1.6, op: 0.7 }),
    raya(G, [[-1.3, 0.1], [-0.2, -0.3], [0.9, -0.4]], { stroke: oscurecer(k.principal, 0.3), sw: 1.6, op: 0.7 })]),
  resplandor: (G, k) => {
    const pts = [];
    const n = 26;
    for (let i = 0; i <= n; i++) {
      const a = Math.PI * (i / n), r = i % 2 ? 1.55 : 1.75;
      pts.push(G.P(-Math.cos(a) * r, 0.55 - Math.sin(a) * r * 0.78));
    }
    pts.push(G.P(1.45, 0.9), G.P(-1.45, 0.9));
    return { atras: [S(suavizar(pts, true, 0.6), k.principal, { stroke: oscurecer(k.principal, 0.25), sw: 1 })], frente: [] };
  },
  fedora: soloFrente((G, k) => [
    S(ala(G, 1.35, 0.1, 0.075), k.principal), S(G.E([[0, -0.52], [0.72, -0.48], [0.86, 0.0], [0.9, 0.09], [0, 0.11]]), k.principal),
    raya(G, [[-0.2, -0.5], [0, -0.42], [0.2, -0.5]], { stroke: oscurecer(k.principal, 0.4), sw: 2 }),
    S(G.E([[0, 0.0], [0.89, 0.0], [0.9, 0.09], [0, 0.11]]), k.secundario)]),
  cloche: soloFrente((G, k) => [
    S(G.E([[0, -0.42], [0.7, -0.36], [1.1, 0.05], [1.12, 0.3], [0.75, 0.38], [0, 0.34]]), k.principal),
    raya(G, [[-1.05, 0.22], [0, 0.3], [1.05, 0.22]], { stroke: k.secundario, sw: 4, cap: 'round' })]),
  'gorra-visera': soloFrente((G, k) => [
    S(G.E([[0, -0.3], [0.8, -0.28], [1.12, 0.0], [1.08, 0.17], [0, 0.14]]), k.principal),
    S(G.E([[0, 0.1], [0.95, 0.1], [1.0, 0.3], [0, 0.34]]), k.secundario),
    S(G.C(0, -0.3, 0.07, 0.04), k.detalle)]),
  'casco-obra': soloFrente((G, k) => [
    S(G.E([[0, -0.38], [0.7, -0.33], [1.05, 0.0], [1.1, 0.14], [0, 0.14]]), k.principal),
    S(G.E([[0, 0.06], [1.3, 0.1], [1.32, 0.2], [0, 0.2]]), k.principal),
    raya(G, [[0, -0.38], [0.02, 0.1]], { stroke: oscurecer(k.principal, 0.35), sw: 2 })]),
  kepi: soloFrente((G, k) => [
    S(G.E([[0, -0.5], [0.75, -0.46], [0.95, 0.1], [0, 0.12]]), k.principal),
    S(G.E([[0, 0.05], [0.95, 0.05], [1.0, 0.2], [0, 0.22]]), k.secundario),
    S(G.E([[0, 0.14], [0.95, 0.16], [1.05, 0.32], [0, 0.3]]), k.detalle),
    S(G.C(0, -0.1, 0.07, 0.05), k.detalle)]),
  canotier: soloFrente((G, k) => [
    S(ala(G, 1.25, 0.1, 0.07), k.principal),
    S(G.E([[0, -0.34], [0.78, -0.33], [0.82, 0.04], [0.85, 0.1], [0, 0.12]]), k.principal),
    S(G.E([[0, 0.0], [0.84, 0.0], [0.85, 0.09], [0, 0.11]]), k.secundario)]),
  pamela: soloFrente((G, k) => [
    S(G.E([[0, -0.1], [1.0, -0.06], [2.1, 0.12], [2.2, 0.26], [1.2, 0.2], [0, 0.17]]), k.principal),
    S(G.E([[0, -0.4], [0.62, -0.36], [0.8, 0.0], [0.82, 0.14], [0, 0.15]]), k.principal),
    S(G.E([[0, 0.03], [0.8, 0.04], [0.82, 0.14], [0, 0.15]]), k.secundario)]),
  bucket: soloFrente((G, k) => [
    S(G.E([[0, -0.46], [0.74, -0.42], [0.92, 0.04], [1.0, 0.12], [0, 0.14]]), k.principal),
    S(G.E([[0, 0.06], [1.15, 0.1], [1.45, 0.24], [0, 0.22]]), k.principal),
    raya(G, [[-0.95, 0.04], [0, 0.1], [0.95, 0.04]], { stroke: oscurecer(k.principal, 0.25), sw: 1.4, op: 0.7 })]),
  beanie: soloFrente((G, k) => [
    S(G.E([[0, -0.46], [0.6, -0.4], [1.04, -0.02], [1.08, 0.2], [0, 0.22]]), k.principal),
    S(G.E([[0, 0.08], [1.08, 0.1], [1.1, 0.24], [0, 0.26]]), k.secundario),
    S(G.C(0, -0.5, 0.1, 0.07), k.detalle)]),
};

export const TOCADOS_ID = Object.keys(TOCADOS);
