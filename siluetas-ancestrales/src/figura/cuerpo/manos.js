// Manos y antebrazo.
import { girarVector, lerp, radianes, unitario } from '../../nucleo/numeros.js';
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

/** Lleva (largo, ancho) de la mano a coordenadas del dibujo: `W` es la muñeca y `d`, hacia dónde apunta. */
const ejesDeMano = (W, d) => (a, c) => [W[0] + d[0] * a - d[1] * c, W[1] + d[1] * a + d[0] * c];

/** Dedo de `desde` a `hasta`, con la punta redonda. */
const dedo = (desde, hasta, anchos) => suavizar(tubo([desde, hasta], anchos, 'redonda'), true);

/** Mano sin dedos sueltos. `nudillos` y `yemas`: su ancho en muñecas; `corte`: dónde empiezan las yemas (fracción del largo). */
function palma(loc, largo, wm, { nudillos, yemas, corte }) {
  const borde = [[-2, wm], [largo * 0.35, wm * nudillos], [largo * corte, wm * yemas]];
  return suavizar([...borde.map(([a, c]) => loc(a, -c)), loc(largo, 0), ...borde.reverse().map(([a, c]) => loc(a, c))], true);
}

/** Mano abierta, con la palma hacia quien mira, al final del antebrazo levantado. */
function manoSaludo(M, s) {
  const b = brazoLado(M, s);
  const L = b.linea;
  const W = L[L.length - 1], P = L[L.length - 2];
  // La mano puede ir girada respecto del antebrazo: positivo la inclina hacia afuera.
  const u = girarVector(unitario([W[0] - P[0], W[1] - P[1]]), radianes(b.manoRot ?? 0) * -s);
  const v = [-u[1], u[0]];
  const wm = M.w.muneca, largo = M.y.puntaMano - M.y.muneca, lp = largo * 0.5, pw = wm * 1.45;
  const ts = -s; // el pulgar queda del lado del cuerpo
  const loc = ejesDeMano(W, u);
  const dir = (ang) => [u[0] * Math.cos(ang) + v[0] * Math.sin(ang) * ts, u[1] * Math.cos(ang) + v[1] * Math.sin(ang) * ts];
  const partes = [suavizar([loc(-3, -wm), loc(lp * 0.45, -pw), loc(lp, -pw * 0.92), loc(lp, pw * 0.92), loc(lp * 0.45, pw), loc(-3, wm)], true)];
  const ab = b.dedos ?? 1; // apertura de los dedos
  const dedos = [[0.72, 0.9, 0.12 * ab], [0.25, 1.0, 0.03 * ab], [-0.22, 0.93, -0.06 * ab], [-0.68, 0.74, -0.16 * ab]];
  const fl = largo * 0.54, wf = pw * 0.27;
  for (const [c, f, ang] of dedos) {
    const base = loc(lp * 0.85, ts * pw * c), d = dir(ang);
    partes.push(dedo(base, [base[0] + d[0] * fl * f, base[1] + d[1] * fl * f], [wf, wf * 0.82]));
  }
  const bp = loc(lp * 0.25, ts * pw * 0.95), dp = dir(0.9);
  partes.push(dedo(bp, [bp[0] + dp[0] * largo * 0.4, bp[1] + dp[1] * largo * 0.4], [wf * 1.15, wf * 0.9]));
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
  const d = girarVector([b.manoDir[0] * s, b.manoDir[1]], radianes(b.manoFlex ?? 0) * s);
  return palma(ejesDeMano(W, d), (M.y.puntaMano - M.y.muneca) * largoMano, M.w.muneca, { nudillos: 1.45, yemas: 1.2, corte: 0.8 });
}

/** Mano que cuelga, orientada según el antebrazo y la flexión de la muñeca, con el pulgar hacia el cuerpo. */
function manoCaida(M, s) {
  const b = brazoLado(M, s);
  const W = b.linea[b.linea.length - 1];
  const a = radianes(b.mano.ang);
  const d = [s * Math.sin(a), Math.cos(a)]; // hacia abajo, abierta hacia afuera
  const wm = M.w.muneca, largo = M.y.puntaMano - M.y.muneca, loc = ejesDeMano(W, d);
  // Pulgar: asoma por el lado del cuerpo, que en `loc` es el positivo para el brazo derecho de quien mira y el negativo para el otro.
  const pulgar = dedo(loc(largo * 0.18, s * wm), loc(largo * 0.56, s * wm * 1.55), [wm * 0.62, wm * 0.5]);
  return [palma(loc, largo, wm, { nudillos: 1.25, yemas: 1.1, corte: 0.75 }), pulgar];
}
