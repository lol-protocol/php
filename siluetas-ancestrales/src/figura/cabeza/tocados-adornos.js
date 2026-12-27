// Coronas, diademas, bandas y plumas.
import { oscurecer } from '../../nucleo/color.js';
import { suavizar } from '../../nucleo/trazos.js';
import { S, raya, soloFrente } from './formas.js';

export const ADORNOS = {
  corona: (G, k) => {
    const pts = [];
    for (let i = 0; i < 5; i++) { const x = -0.8 + i * 0.4; pts.push(G.P(x, -0.3), G.P(x + 0.2, -0.05)); }
    return { atras: [], frente: [S(suavizar([G.P(-0.9, 0.12), ...pts, G.P(0.9, 0.12), G.P(0.9, 0.12), G.P(0.6, 0.15), G.P(0, 0.16), G.P(-0.6, 0.15)].map((p, i, a) => (i > 0 && i < a.length - 4 ? [p[0], p[1], true] : p))), k.principal, { stroke: oscurecer(k.principal, 0.35), sw: 1 }),
      S(G.C(0, -0.02, 0.07, 0.05), k.detalle)] };
  },
  diadema: soloFrente((G, k) => [raya(G, [[-1.0, 0.24], [-0.5, 0.1], [0, 0.07], [0.5, 0.1], [1.0, 0.24]], { stroke: k.principal, sw: G.headH * 0.06, cap: 'round' }), S(G.C(0, 0.07, 0.07, 0.04), k.detalle)]),
  'corona-flores': (G, k) => {
    const f = [];
    for (let i = 0; i < 9; i++) {
      const a = Math.PI * (0.05 + (i / 8) * 0.9), x = -Math.cos(a) * 1.0, y = 0.2 - Math.sin(a) * 0.3;
      f.push(S(G.C(x, y, 0.13, 0.1), i % 2 ? k.secundario : k.detalle, { stroke: oscurecer(k.principal, 0.2), sw: 0.8 }));
    }
    return { atras: [], frente: [raya(G, [[-1.02, 0.28], [-0.6, -0.02], [0, -0.12], [0.6, -0.02], [1.02, 0.28]], { stroke: k.principal, sw: 4, cap: 'round' }), ...f] };
  },
  kokoshnik: soloFrente((G, k) => [
    S(suavizar([G.P(-1.0, 0.25), G.P(-0.8, -0.1), G.P(-0.35, -0.38), G.P(0, -0.42), G.P(0.35, -0.38), G.P(0.8, -0.1), G.P(1.0, 0.25), G.P(0.5, 0.2), G.P(0, 0.18), G.P(-0.5, 0.2)]), k.principal, { stroke: k.detalle, sw: 2 }),
    ...[-0.5, 0, 0.5].map((x) => S(G.C(x, x ? -0.12 : -0.2, 0.07, 0.05), k.detalle))]),
  trarilonko: soloFrente((G, k) => [
    raya(G, [[-1.02, 0.28], [-0.5, 0.08], [0, 0.05], [0.5, 0.08], [1.02, 0.28]], { stroke: k.principal, sw: G.headH * 0.08, cap: 'round' }),
    ...[-0.8, -0.4, 0, 0.4, 0.8].map((x) => S(G.C(x, 0.15 + Math.abs(x) * 0.12, 0.07, 0.07), k.secundario, { stroke: oscurecer(k.secundario, 0.3), sw: 0.8 }))]),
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
};
