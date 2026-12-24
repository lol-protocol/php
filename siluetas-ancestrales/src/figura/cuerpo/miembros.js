// Torso, brazos, piernas, pie, cuello y deformación.
import { espejo, suavizar, tubo } from '../../nucleo/trazos.js';
import { girarVector, lerp, limitar, radianes } from '../../nucleo/numeros.js';

/** Mitad derecha del contorno del torso (de la base del cuello a la entrepierna), desplazada `d` hacia afuera. */
export function perfilTorso(M, d = 0) {
  const { y, w, H } = M;
  const f = M.sexo === 'f' && M.u > 0.6 ? 1 : 0;
  const pts = [
    [0, y.cuello + (y.hombro - y.cuello) * 0.55, true],
    [w.cuello * 1.08 + d * 0.3, y.hombro - H * 0.016],
    [w.cuello + (w.hombro - w.cuello) * 0.58 + d * 0.5, y.hombro - H * 0.004],
    [w.hombro + d * 0.9, y.hombro + H * 0.014],
    [w.hombro - H * 0.003 + d, y.hombro + H * 0.045],
    [w.pecho + H * 0.003 * f + d, lerp(y.axila, y.pecho, 0.6)],
    [w.pecho + H * 0.006 * f + d, y.pecho + H * 0.012],
    [lerp(w.pecho, w.cintura, 0.6) + d, lerp(y.pecho, y.cintura, 0.6)],
    [w.cintura + d, y.cintura],
    [lerp(w.cintura, w.cadera, 0.7) + d, lerp(y.cintura, y.cadera, 0.6)],
    [w.cadera + d, y.cadera],
    [w.cadera * 0.97 + d, lerp(y.cadera, y.entrepierna, 0.6)],
    [0, y.entrepierna + H * 0.004, true],
  ];
  return pts;
}

/** Contorno completo del torso (para la piel y para ropa ceñida). */
export function trazoTorso(M, d = 0) {
  return suavizar(espejo(perfilTorso(M, d), M.cx));
}

export const lado = (pts, s, cx) => pts.map((p) => [cx + s * (p[0]), p[1], p[2]]);

/**
 * Línea central del brazo en el lado `s` (+1 a la derecha de quien mira, -1 a su izquierda), con la pose que le toca:
 * caído, en la cintura, en el bolsillo o saludando.
 */
export function brazoLado(M, s) {
  const b = M.brazos[s];
  return { ...b, linea: lado(b.linea, s, M.cx) };
}

/**
 * Centro (x, y) y semiancho de un miembro donde `claves` (un número por punto de la línea) vale `v`. Por debajo del último
 * punto sigue la dirección del tramo final, hasta `tope` veces su largo (1 = nada).
 */
function puntoDelMiembro({ linea, anchos }, claves, v, tope) {
  let i = 0;
  while (i < claves.length - 2 && v > claves[i + 1]) i++;
  const t = limitar((v - claves[i]) / ((claves[i + 1] - claves[i]) || 1), 0, tope);
  return { x: lerp(linea[i][0], linea[i + 1][0], t), y: lerp(linea[i][1], linea[i + 1][1], t), w: lerp(anchos[i], anchos[i + 1], t) };
}

/**
 * Punto del brazo según el parámetro `uu`, que para el brazo caído es la altura y para los demás recorre los mismos tramos.
 * Más allá de la muñeca sigue la dirección del antebrazo.
 */
export function brazoEnU(M, s, uu) {
  const b = brazoLado(M, s);
  return puntoDelMiembro(b, b.u, uu, 1.6);
}

/** Punto de una pierna (o de cualquier línea con anchos) a la altura `yy`. */
export const lineaEnY = (Lg, yy, tope = 1.3) => puntoDelMiembro(Lg, Lg.linea.map((q) => q[1]), yy, tope);

/** Línea central de la pierna del lado `s` con su pie, en coordenadas absolutas. */
export function piernaLado(M, s) {
  const p = M.piernas[s];
  return { linea: lado(p.linea, s, M.cx), anchos: p.anchos, pie: { ...p.pie, x: M.cx + s * p.pie.x } };
}

/** Contorno de un miembro, ensanchado `holgura`. */
const trazoMiembro = ({ linea, anchos }, holgura) => suavizar(tubo(linea, anchos.map((a) => a + holgura)));

export const trazoBrazo = (M, s, holgura = 0) => trazoMiembro(brazoLado(M, s), holgura);
export const trazoPierna = (M, s, holgura = 0) => trazoMiembro(piernaLado(M, s), holgura);

/** Pie visto de frente; `giro` abre la punta hacia afuera. */
export function trazoPie(M, s) {
  const { x: xx, y0, y1, ancho, largo, giro } = piernaLado(M, s).pie;
  const punta = s * largo * Math.tan(radianes(giro ?? 10));
  const pts = [
    [xx - ancho * 0.78, y0 - 4],
    [xx - ancho * 0.9, y0 + (y1 - y0) * 0.55],
    [xx - ancho * 1.25 + punta, y1 - largo * 0.15],
    [xx + punta * 1.3, y1 + 0.5],
    [xx + ancho * 1.25 + punta, y1 - largo * 0.15],
    [xx + ancho * 0.9, y0 + (y1 - y0) * 0.55],
    [xx + ancho * 0.78, y0 - 4],
  ];
  return suavizar(pts, true);
}

export function trazoCuello(M) {
  const { cx, y, w, H } = M;
  const top = y.menton - H * 0.025;
  // El cuello se inclina con la cabeza: la parte de arriba gira alrededor del arranque en los hombros.
  const ang = radianes(M.pose.cabeza ?? 0);
  const girar = (p, peso) => {
    const [dx, dy] = girarVector([p[0] - cx, p[1] - y.hombro], ang * peso);
    return [cx + dx, y.hombro + dy, p[2]];
  };
  const pts = [
    girar([cx - w.cuello, top], 1), girar([cx + w.cuello, top, true], 1),
    girar([cx + w.cuello * 1.05, lerp(top, y.hombro, 0.5)], 0.5),
    [cx + w.cuello * 1.35, y.hombro - H * 0.012],
    [cx, y.hombro + H * 0.012, true],
    [cx - w.cuello * 1.35, y.hombro - H * 0.012],
    girar([cx - w.cuello * 1.05, lerp(top, y.hombro, 0.5)], 0.5),
  ];
  return suavizar(pts, true);
}

/**
 * Deformación suave de la figura por su pose: un hombro más bajo que el otro y la columna con una curva (la cabeza
 * se desplaza sobre las caderas). Se aplica a todas las formas, ropa incluida, y deja quietos los pies y las caderas.
 */
export function deformar(M) {
  const { cx, y, H } = M;
  const tilt = Math.tan(radianes(M.pose.hombros ?? 0));
  const sway = (M.pose.columna ?? 0) * H;
  if (Math.abs(tilt) < 1e-6 && Math.abs(sway) < 1e-6) return null;
  const paso = (t) => { const c = limitar(t, 0, 1); return c * c * (3 - 2 * c); };
  return (x, yy) => {
    const wTilt = paso((y.cintura - yy) / (y.cintura - y.hombro));
    const wSway = paso((y.cadera - yy) / (y.cadera - y.menton)) ** 1.3;
    return [x + sway * wSway, yy + (x - cx) * tilt * wTilt];
  };
}
