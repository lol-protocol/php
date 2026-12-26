// Gorros, gorras y cascos.
import { oscurecer } from '../../nucleo/color.js';
import { suavizar } from '../../nucleo/trazos.js';
import { S, raya, soloFrente } from './formas.js';

export const GORROS = {
  boina: soloFrente((G, k) => [
    S(G.E([[0, -0.3], [0.8, -0.28], [1.3, -0.05], [1.2, 0.17], [0.7, 0.17], [0, 0.15]]), k.principal),
    S(G.C(0, -0.3, 0.08, 0.03), k.secundario)]),
  'gorra-plana': soloFrente((G, k) => [
    S(G.E([[0, -0.2], [0.8, -0.2], [1.25, 0.0], [1.2, 0.18], [0, 0.14]]), k.principal),
    S(G.E([[0, 0.1], [0.9, 0.12], [0.95, 0.2], [0, 0.18]]), k.secundario)]),
  'gorra-visera': soloFrente((G, k) => [
    S(G.E([[0, -0.3], [0.8, -0.28], [1.12, 0.0], [1.08, 0.17], [0, 0.14]]), k.principal),
    S(G.E([[0, 0.1], [0.95, 0.1], [1.0, 0.3], [0, 0.34]]), k.secundario),
    S(G.C(0, -0.3, 0.07, 0.04), k.detalle)]),
  fez: soloFrente((G, k) => [S(G.E([[0, -0.5], [0.62, -0.48], [0.78, 0.15], [0, 0.17]]), k.principal), raya(G, [[0, -0.5], [0.3, -0.35], [0.5, 0.0]], { stroke: k.detalle, sw: 3, cap: 'round' })]),
  kufi: soloFrente((G, k) => [S(G.E([[0, -0.15], [0.7, -0.1], [1.0, 0.1], [0.96, 0.2], [0, 0.17]]), k.principal)]),
  'gorro-lana': soloFrente((G, k) => [
    S(G.E([[0, -0.45], [0.5, -0.4], [1.0, -0.05], [1.1, 0.22], [0, 0.22]]), k.principal),
    ...[1, -1].map((s) => S(suavizar([G.P(s * 1.0, 0.25), G.P(s * 1.1, 0.55), G.P(s * 1.0, 0.95), G.P(s * 0.88, 0.58)]), k.principal)),
    S(G.E([[0, 0.1], [1.06, 0.1], [1.1, 0.24], [0, 0.26]]), k.secundario),
    S(G.C(0, -0.48, 0.08, 0.06), k.detalle)]),
  beanie: soloFrente((G, k) => [
    S(G.E([[0, -0.46], [0.6, -0.4], [1.04, -0.02], [1.08, 0.2], [0, 0.22]]), k.principal),
    S(G.E([[0, 0.08], [1.08, 0.1], [1.1, 0.24], [0, 0.26]]), k.secundario),
    S(G.C(0, -0.5, 0.1, 0.07), k.detalle)]),
  'gorro-frigio': soloFrente((G, k) => [S(suavizar([G.P(-1.05, 0.25), G.P(-0.9, -0.15), G.P(-0.2, -0.45), G.P(0.5, -0.6), G.P(0.7, -0.45), G.P(0.35, -0.3), G.P(0.95, -0.1), G.P(1.05, 0.25), G.P(0, 0.2)]), k.principal)]),
  'gorro-mongol': soloFrente((G, k) => [
    S(G.E([[0, -0.52], [0.6, -0.46], [0.96, -0.04], [0, 0.04]]), k.principal),
    S(G.E([[0, -0.05], [1.2, 0.0], [1.38, 0.26], [0.95, 0.22], [0, 0.18]]), k.secundario),
    S(G.C(0, -0.55, 0.08, 0.06), k.detalle)]),
  kalpak: soloFrente((G, k) => [
    S(G.E([[0, -0.82], [0.8, -0.8], [0.9, 0.1], [0, 0.14]]), k.principal),
    S(G.E([[0, -0.84], [0.82, -0.82], [0.8, -0.6], [0, -0.58]]), k.secundario),
    S(G.E([[0, 0.0], [0.92, 0.0], [0.93, 0.13], [0, 0.15]]), k.secundario, { op: 0.8 })]),
  ushanka: (G, k) => {
    const gorro = G.E([[0, -0.4], [0.7, -0.35], [1.2, 0.0], [1.28, 0.3], [1.1, 0.55], [1.0, 0.1], [0.9, 0.2], [0, 0.2]]);
    return { atras: [], frente: [S(gorro, k.principal), S(gorro, k.secundario, { op: 0.55 })] };
  },
  birrete: soloFrente((G, k) => [
    S(G.E([[0, -0.15], [0.86, -0.1], [0.98, 0.15], [0, 0.18]]), k.principal),
    S(G.C(0, -0.17, 0.07, 0.05), k.detalle)]),
  kepi: soloFrente((G, k) => [
    S(G.E([[0, -0.5], [0.75, -0.46], [0.95, 0.1], [0, 0.12]]), k.principal),
    S(G.E([[0, 0.05], [0.95, 0.05], [1.0, 0.2], [0, 0.22]]), k.secundario),
    S(G.E([[0, 0.14], [0.95, 0.16], [1.05, 0.32], [0, 0.3]]), k.detalle),
    S(G.C(0, -0.1, 0.07, 0.05), k.detalle)]),
  'casco-obra': soloFrente((G, k) => [
    S(G.E([[0, -0.38], [0.7, -0.33], [1.05, 0.0], [1.1, 0.14], [0, 0.14]]), k.principal),
    S(G.E([[0, 0.06], [1.3, 0.1], [1.32, 0.2], [0, 0.2]]), k.principal),
    raya(G, [[0, -0.38], [0.02, 0.1]], { stroke: oscurecer(k.principal, 0.35), sw: 2 })]),
  'casco-romano': (G, k) => ({
    atras: [S(suavizar([G.P(-0.05, -0.5), G.P(0, -0.7), G.P(0.05, -0.5)]), k.secundario), S(G.E([[0, -0.62], [0.12, -0.6], [0.14, -0.3], [0, -0.28]]), k.secundario)],
    frente: [S(G.E([[0, -0.22], [0.6, -0.2], [1.0, 0.0], [1.12, 0.4], [1.05, 0.7], [0.95, 0.55], [0.85, 0.2], [0, 0.18]]), k.principal),
      S(G.E([[0, 0.1], [0.95, 0.1], [0.97, 0.18], [0, 0.2]]), k.detalle)],
  }),
  'casco-nasal': soloFrente((G, k) => [
    S(G.E([[0, -0.3], [0.6, -0.26], [1.0, 0.0], [1.06, 0.3], [0.98, 0.4], [0.82, 0.22], [0, 0.2]]), k.principal),
    S(G.E([[0, 0.12], [0.06, 0.12], [0.1, 0.6], [0, 0.66]]), k.principal)]),
};
