// Manos y antebrazo.
import { lerp } from '../../nucleo/numeros.js';
import { suavizar, tubo } from '../../nucleo/trazos.js';
import { brazoEnU, brazoLado } from './miembros.js';

/** Piezas (rutas) de la mano; vacío si el brazo está en el bolsillo (la mano no se ve). */
export function trazoMano(M, s) {
  const b = M.brazos[s];
  if (b.tipo === 'saludo' || b.tipo === 'extendido') return manoSaludo(M, s);
  if (b.tipo === 'bolsillo' || b.tipo === 'espalda') return [];
  if (b.tipo === 'visera') return [manoCerrada(M, s, 1.05)];
  if (['cintura', 'pecho', 'juntas', 'cruzado', 'menton'].includes(b.tipo)) return [manoCerrada(M, s)];
  return manoCaida(M, s);
}

/** Mano abierta, con la palma hacia quien mira, al final del antebrazo levantado. */
function manoSaludo(M, s) {
  const b = brazoLado(M, s);
  const L = b.linea;
  const W = L[L.length - 1], P = L[L.length - 2];
  const l = Math.hypot(W[0] - P[0], W[1] - P[1]) || 1;
  let u = [(W[0] - P[0]) / l, (W[1] - P[1]) / l];
  // La mano puede ir girada respecto del antebrazo: positivo la inclina hacia afuera.
  const rot = ((b.manoRot ?? 0) * Math.PI) / 180 * (s > 0 ? -1 : 1);
  u = [u[0] * Math.cos(rot) - u[1] * Math.sin(rot), u[0] * Math.sin(rot) + u[1] * Math.cos(rot)];
  const v = [-u[1], u[0]];
  const wm = M.w.muneca, largo = M.y.puntaMano - M.y.muneca, palma = largo * 0.5, pw = wm * 1.45;
  const ts = -s; // el pulgar queda del lado del cuerpo
  const loc = (a, c) => [W[0] + u[0] * a + v[0] * c, W[1] + u[1] * a + v[1] * c];
  const dir = (ang) => [u[0] * Math.cos(ang) + v[0] * Math.sin(ang) * ts, u[1] * Math.cos(ang) + v[1] * Math.sin(ang) * ts];
  const partes = [suavizar([loc(-3, -wm), loc(palma * 0.45, -pw), loc(palma, -pw * 0.92), loc(palma, pw * 0.92), loc(palma * 0.45, pw), loc(-3, wm)], true)];
  const ab = b.dedos ?? 1; // apertura de los dedos
  const dedos = [[0.72, 0.9, 0.12 * ab], [0.25, 1.0, 0.03 * ab], [-0.22, 0.93, -0.06 * ab], [-0.68, 0.74, -0.16 * ab]];
  const fl = largo * 0.54, wf = pw * 0.27;
  for (const [c, f, ang] of dedos) {
    const base = loc(palma * 0.85, ts * pw * c), d = dir(ang);
    const fin = [base[0] + d[0] * fl * f, base[1] + d[1] * fl * f];
    partes.push(suavizar(tubo([base, fin], [wf, wf * 0.82], 'redonda'), true));
  }
  const bp = loc(palma * 0.25, ts * pw * 0.95), dp = dir(0.9);
  partes.push(suavizar(tubo([bp, [bp[0] + dp[0] * largo * 0.4, bp[1] + dp[1] * largo * 0.4]], [wf * 1.15, wf * 0.9], 'redonda'), true));
  return partes;
}

/** Antebrazo desde el parámetro `uDesde` hasta la muñeca (se dibuja sobre mantos que lo taparían). */
export function trazoAntebrazo(M, s, uDesde) {
  const n = 4, linea = [], anchos = [];
  const uFin = M.brazos[s].u[M.brazos[s].u.length - 1];
  for (let i = 0; i <= n; i++) {
    const q = brazoEnU(M, s, lerp(uDesde, uFin, i / n));
    linea.push([q.x, q.y]); anchos.push(q.w);
  }
  return suavizar(tubo(linea, anchos, 'plana'));
}

/** Mano cerrada o de canto, apoyada en el cuerpo; `largoMano` es su largo respecto de la mano abierta. */
function manoCerrada(M, s, largoMano = 0.62) {
  const b = brazoLado(M, s);
  const W = b.linea[b.linea.length - 1];
  const fx = ((b.manoFlex ?? 0) * Math.PI) / 180 * s;
  const d0 = [b.manoDir[0] * s, b.manoDir[1]];
  const d = [d0[0] * Math.cos(fx) - d0[1] * Math.sin(fx), d0[0] * Math.sin(fx) + d0[1] * Math.cos(fx)];
  const v = [-d[1], d[0]];
  const wm = M.w.muneca, largo = (M.y.puntaMano - M.y.muneca) * largoMano;
  const loc = (a, c) => [W[0] + d[0] * a + v[0] * c, W[1] + d[1] * a + v[1] * c];
  return suavizar([loc(-2, -wm), loc(largo * 0.35, -wm * 1.45), loc(largo * 0.8, -wm * 1.2), loc(largo, 0), loc(largo * 0.8, wm * 1.2), loc(largo * 0.35, wm * 1.45), loc(-2, wm)], true);
}

/** Mano que cuelga, orientada según el antebrazo y la flexión de la muñeca, con el pulgar hacia el cuerpo. */
function manoCaida(M, s) {
  const b = brazoLado(M, s);
  const W = b.linea[b.linea.length - 1];
  const a = (b.mano.ang * Math.PI) / 180;
  const d = [s * Math.sin(a), Math.cos(a)]; // hacia abajo, abierta hacia afuera
  const v = [-d[1], d[0]];
  const wm = M.w.muneca, largo = M.y.puntaMano - M.y.muneca;
  const loc = (t, c) => [W[0] + d[0] * t + v[0] * c, W[1] + d[1] * t + v[1] * c];
  const palma = suavizar([loc(-2, -wm), loc(largo * 0.35, -wm * 1.25), loc(largo * 0.75, -wm * 1.1), loc(largo, 0), loc(largo * 0.75, wm * 1.1), loc(largo * 0.35, wm * 1.25), loc(-2, wm)], true);
  // Pulgar: asoma por el lado del cuerpo.
  const lado = s; // v apunta hacia -x: el lado del cuerpo es +v para el brazo derecho de quien mira y -v para el otro
  const bp = loc(largo * 0.18, lado * wm * 1.0), fin = loc(largo * 0.56, lado * wm * 1.55);
  return [palma, suavizar(tubo([bp, fin], [wm * 0.62, wm * 0.5], 'redonda'), true)];
}
