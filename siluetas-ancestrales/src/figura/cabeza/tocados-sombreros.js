// Sombreros con ala.
import { oscurecer } from '../../nucleo/color.js';
import { suavizar } from '../../nucleo/trazos.js';
import { S, raya, soloFrente } from './formas.js';

const ala = (G, rx, y, ry = 0.08) => G.C(0, y, rx, ry);

export const SOMBREROS = {
  'sombrero-ala-ancha': soloFrente((G, k) => [
    S(ala(G, 1.9, 0.14, 0.13), k.principal), S(G.E([[0, -0.46], [0.7, -0.44], [0.95, 0.04], [0.97, 0.14], [0, 0.17]]), k.principal),
    S(G.E([[0, 0.05], [0.96, 0.03], [0.98, 0.14], [0, 0.16]]), k.secundario) ]),
  'sombrero-copa': soloFrente((G, k) => [
    S(ala(G, 1.35, 0.1, 0.07), k.principal), S(G.E([[0, -0.85], [0.78, -0.85], [0.84, 0.1], [0, 0.12]]), k.principal),
    S(G.E([[0, -0.06], [0.84, -0.04], [0.86, 0.08], [0, 0.1]]), k.secundario) ]),
  bombin: soloFrente((G, k) => [
    S(ala(G, 1.25, 0.1, 0.08), k.principal), S(G.E([[0, -0.46], [0.7, -0.4], [0.9, -0.1], [0.92, 0.09], [0, 0.11]]), k.principal),
    S(G.E([[0, 0.0], [0.91, 0.0], [0.92, 0.09], [0, 0.11]]), k.secundario) ]),
  fedora: soloFrente((G, k) => [
    S(ala(G, 1.35, 0.1, 0.075), k.principal), S(G.E([[0, -0.52], [0.72, -0.48], [0.86, 0.0], [0.9, 0.09], [0, 0.11]]), k.principal),
    raya(G, [[-0.2, -0.5], [0, -0.42], [0.2, -0.5]], { stroke: oscurecer(k.principal, 0.4), sw: 2 }),
    S(G.E([[0, 0.0], [0.89, 0.0], [0.9, 0.09], [0, 0.11]]), k.secundario)]),
  cloche: soloFrente((G, k) => [
    S(G.E([[0, -0.42], [0.7, -0.36], [1.1, 0.05], [1.12, 0.3], [0.75, 0.38], [0, 0.34]]), k.principal),
    raya(G, [[-1.05, 0.22], [0, 0.3], [1.05, 0.22]], { stroke: k.secundario, sw: 4, cap: 'round' })]),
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
  chupalla: soloFrente((G, k) => [
    S(ala(G, 1.8, 0.14, 0.12), k.principal, { stroke: oscurecer(k.principal, 0.25), sw: 1 }),
    S(G.E([[0, -0.38], [0.68, -0.36], [0.82, 0.04], [0.85, 0.14], [0, 0.17]]), k.principal),
    S(G.E([[0, 0.02], [0.84, 0.03], [0.86, 0.13], [0, 0.16]]), k.secundario)]),
  'sombrero-bombin-andino': soloFrente((G, k) => [
    S(suavizar([G.P(-0.82, 0.1), G.P(-0.78, -0.2), G.P(0, -0.34), G.P(0.78, -0.2), G.P(0.82, 0.1), G.P(0, 0.14)]), k.principal),
    S(G.E([[0, 0.02], [0.82, 0.02], [0.82, 0.1], [0, 0.14]]), k.secundario)]),
  'sombrero-conico': soloFrente((G, k) => [
    S(suavizar([G.P(-1.9, 0.25), G.P(-0.5, -0.1), G.P(0, -0.85), G.P(0.5, -0.1), G.P(1.9, 0.25), G.P(0, 0.1)]), k.principal, { stroke: oscurecer(k.principal, 0.3), sw: 1 }),
    raya(G, [[-0.7, 0.03], [0, 0.12], [0.7, 0.03]], { stroke: k.secundario, sw: 2 })]),
  tricornio: soloFrente((G, k) => [
    S(suavizar([G.P(-1.8, 0.05), G.P(-0.9, -0.35), G.P(0, -0.1), G.P(0.9, -0.35), G.P(1.8, 0.05), G.P(1.0, 0.15), G.P(0, 0.16), G.P(-1.0, 0.15)].map((p, i) => (i === 0 || i === 4 || i === 2 ? [p[0], p[1], true] : p))), k.principal),
    raya(G, [[-1.7, 0.06], [-0.9, -0.34], [0, -0.09], [0.9, -0.34], [1.7, 0.06]], { stroke: k.detalle, sw: 2 })]),
  bicornio: soloFrente((G, k) => [
    S(suavizar([[...G.P(-2.0, 0.0), true], G.P(-1.0, -0.6), G.P(0, -0.7), G.P(1.0, -0.6), [...G.P(2.0, 0.0), true], G.P(1.0, 0.1), G.P(0, 0.14), G.P(-1.0, 0.1)]), k.principal),
    raya(G, [[-1.85, 0.0], [-1.0, -0.55], [0, -0.64], [1.0, -0.55], [1.85, 0.0]], { stroke: k.detalle, sw: 2.5 })]),
};
