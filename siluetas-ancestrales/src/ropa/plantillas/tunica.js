// Plantilla `tunica`: túnicas, camisas y vestidos de torso. Es la que más parámetros lee: `forma`, `escote`, `manga`,
// `largo`, `cintura`, `holgura`, `vuelo`, `pliegues`, `bandas`, `botones`, `cruzada`, `flecos` y los ribetes y
// bordados.
import { suavizar, espejo } from '../../nucleo/trazos.js';
import { lerp } from '../../nucleo/numeros.js';
import { yLargo, anchoEn } from './medidas.js';
import { bandaDelBajo, bordeDeEscote, boton, franja, linea, parte, pliegues, relleno, sombraDe, volantes } from './formas.js';
import { ESCOTES_SIN_HOMBRO, perfilVestido } from './torso.js';
import { mangas } from './mangas.js';
import { adornosTorso, tirantesDe, flecos } from './adornos.js';

/** Ribete del escote. */
function ribeteEscote(M, p, k, per) {
  if (p.ribete === false || !k.ribete) return [];
  return [linea(bordeDeEscote(per.escote, M.cx), k.ribete, Math.max(3, M.H * 0.008), 1, { cap: 'butt' })];
}

/** Bandas verticales (clavus, rayas de túnica). */
function bandasVerticales(M, p, k, per) {
  const det = [];
  const { H, y, cx } = M;
  const prof = per.perfil;
  if (p.bandas) {
    const bw = H * (p.bandasAncho ?? 0.012);
    for (const f of p.bandas === 'central' ? [0] : [-0.32, 0.32]) {
      const xs = (yy) => f * anchoEn(prof, yy) * (p.bandas === 'central' ? 1 : 1.35);
      det.push(linea(`M${cx + xs(y.hombro + H * 0.02)} ${y.hombro + H * 0.02}L${cx + xs(per.yBajo)} ${per.yBajo - 1}`, k.ribete, bw, 1, { cap: 'butt' }));
    }
  }
  return det;
}

/** Cruzada (kimono, hanfu, hanbok, camisón cruzado). */
function cruzada(M, p, k, per) {
  const det = [];
  const { H, y, cx } = M;
  const prof = per.perfil;
  if (p.cruzada) {
    const sg = p.cruzada === 'izq' ? -1 : 1;
    const a = [cx - sg * M.w.cuello * 1.1, y.hombro - H * 0.012], b = [cx + sg * anchoEn(prof, y.cintura) * 0.55,
      y.cintura + H * 0.05], c2 = [cx + sg * anchoEn(prof, y.cadera) * 0.85, per.yBajo - 1];
    det.push(linea(`M${a[0]} ${a[1]}Q${lerp(a[0], b[0], 0.4)} ${lerp(a[1], b[1], 0.7)} ${b[0]} ${b[1]}L${c2[0]} ${c2[1]}`, k.ribete, Math.max(3, H * 0.008), 1, { cap: 'butt' }));
    det.push(linea(`M${a[0]} ${a[1]}Q${lerp(a[0], b[0], 0.3) - sg * 5} ${lerp(a[1], b[1], 0.8)} ${b[0] - sg * 4} ${b[1]}L${c2[0] - sg * 4} ${c2[1]}`, sombraDe(k.principal), 1.4, 0.55));
  }
  return det;
}

/** Abertura central con botones. */
function botonesCentrales(M, p, k, per) {
  const det = [];
  const { H, y, cx } = M;
  if (p.botones) {
    const n = p.botones, y1 = p.escote === 'v' ? y.hombro + H * 0.1 : y.hombro + H * 0.05;
    det.push(linea(`M${cx} ${y1}L${cx} ${per.yBajo - 2}`, sombraDe(k.principal), 1.3, 0.6));
    for (let i = 0; i < n; i++) {
      const yy = lerp(y1 + H * 0.02, Math.min(per.yBajo - H * 0.03, y.entrepierna), i / Math.max(1, n - 1));
      det.push(boton(cx, yy, 3, k.detalle));
    }
  }
  return det;
}

function detallesDeBajo(M, p, k, ctx, per) {
  const det = [];
  const { H, y, cx } = M;
  const prof = per.perfil;
  if (p.pliegues) det.push(...pliegues(M, prof, y.cintura + H * 0.02, per.yBajo, p.pliegues, k.principal));
  if (p.flecos) det.push(...flecos(M, per.yBajo, per.xBajo, k.ribete));
  det.push(...volantes(M, p, k, { perfil: prof, yBajo: per.yBajo, caida: 0.02 }));
  if (p.bordadoPecho) {
    const yy = y.pecho + H * 0.02, x = M.w.pecho * 0.6;
    det.push({ d: franja(cx, x, yy, x, yy + H * 0.03), fill: ctx.patron(p.bordadoPecho, k.ribete, k.detalle, 0.7) });
  }
  return det;
}

export function tunica(M, p, k, ctx) {
  const { H, cx } = M;
  const d = (p.holgura ?? 0.012) * H;
  const yHem = yLargo(M, p.largo ?? 'rodilla');
  const F = relleno(p, k, ctx);
  const sinHombro = ESCOTES_SIN_HOMBRO.includes(p.escote);
  const sinM = p.manga === 'sin' || sinHombro;
  const per = perfilVestido(M, { d, cin: p.cintura ?? 1, vuelo: p.vuelo ?? 0.03, yHem, sinMangas: sinM, escote: p.escote ?? 'redondo', prof: p.prof ?? 1,
    bajo: p.bajo ?? 'recto', forma: p.forma });
  const partes = [parte(suavizar(espejo(per.completo, cx)), F, k)];
  if (sinHombro) partes.push(...tirantesDe(M, p.escote, p, F, k, p.lado === 'izq' ? -1 : 1));
  const m = mangas(M, sinHombro ? 'sin' : (p.manga ?? 'larga'), d * 0.9, k, F, p.vuelo ?? 0.03,
    p.puños !== false && p.ribete !== false && !!k.ribete && p.puños);
  partes.push(...m.partes);
  const detalles = [...m.detalles];
  const ad = adornosTorso(M, p, k, per, m.fins);
  partes.push(...ad.partes); detalles.push(...ad.detalles);
  for (const f of [
    ribeteEscote(M, p, k, per),
    bandaDelBajo(M, p, k, ctx, { perfil: per.perfil, xBajo: per.xBajo, yBajo: per.yBajo, alto: 0.025 }),
    bandasVerticales(M, p, k, per),
    cruzada(M, p, k, per),
    botonesCentrales(M, p, k, per),
    detallesDeBajo(M, p, k, ctx, per),
  ]) detalles.push(...f);
  return { atras: ad.atras, partes, detalles };
}
