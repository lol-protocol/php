// Torso, brazos, piernas, pie, cuello y deformación.
import { espejo, suavizar, tubo } from '../../nucleo/trazos.js';
import { lerp, limitar } from '../../nucleo/numeros.js';

/**
 * Mitad derecha del contorno del torso (de la base del cuello a la entrepierna), desplazada `d` hacia afuera.
 * @deprecated `desde` y `hasta` (desde 2026-11, PR de limpieza) no se usan: ninguna llamada los pasa y la función siempre devuelve el torso completo. Se conservan como referencia.
 */
export function perfilTorso(M, d = 0, { desde = 'cuello', hasta = 'entrepierna' } = {}) {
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
 * Punto del brazo (x, y absolutos y semiancho) según el parámetro `uu`, que para el brazo caído es la altura y
 * y para los demás recorre los mismos tramos. Más allá de la muñeca sigue la dirección del antebrazo.
 */
export function brazoEnU(M, s, uu) {
  const { linea: L, anchos: A, u: U } = brazoLado(M, s);
  for (let i = 0; i < L.length - 1; i++) {
    if (uu <= U[i + 1] || i === L.length - 2) {
      const t = limitar((uu - U[i]) / ((U[i + 1] - U[i]) || 1), 0, 1.6);
      return { x: lerp(L[i][0], L[i + 1][0], t), y: lerp(L[i][1], L[i + 1][1], t), w: lerp(A[i], A[i + 1], t) };
    }
  }
  return { x: L[0][0], y: L[0][1], w: A[0] };
}

/**
 * Centro y ancho de una línea con anchos (pierna o brazo) a la altura `yy`, interpolando entre sus puntos.
 * `tope` es cuánto se deja extrapolar por debajo del último punto (1 = nada).
 */
export function lineaEnY(Lg, yy, tope = 1.3) {
  const { linea, anchos } = Lg;
  for (let j = 0; j < linea.length - 1; j++) {
    if (yy <= linea[j + 1][1] || j === linea.length - 2) {
      const tt = limitar((yy - linea[j][1]) / ((linea[j + 1][1] - linea[j][1]) || 1), 0, tope);
      return { x: lerp(linea[j][0], linea[j + 1][0], tt), w: lerp(anchos[j], anchos[j + 1], tt) };
    }
  }
  return { x: linea[0][0], w: anchos[0] };
}

/** Línea central de la pierna del lado `s` con su pie, en coordenadas absolutas. */
export function piernaLado(M, s) {
  const p = M.piernas[s];
  return { linea: lado(p.linea, s, M.cx), anchos: p.anchos, pie: { ...p.pie, x: M.cx + s * p.pie.x } };
}

export function trazoBrazo(M, s, holgura = 0) {
  const b = brazoLado(M, s);
  return suavizar(tubo(b.linea, b.anchos.map((a) => a + holgura)));
}

export function trazoPierna(M, s, holgura = 0) {
  const p = piernaLado(M, s);
  return suavizar(tubo(p.linea, p.anchos.map((a) => a + holgura)));
}

/** Pie visto de frente; `giro` abre la punta hacia afuera. */
export function trazoPie(M, s) {
  const { x: xx, y0, y1, ancho, largo, giro } = piernaLado(M, s).pie;
  const punta = s * largo * Math.tan(((giro ?? 10) * Math.PI) / 180);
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
  const ang = ((M.pose.cabeza ?? 0) * Math.PI) / 180;
  const girar = (p, peso) => {
    const a = ang * peso, c = Math.cos(a), n = Math.sin(a), dx = p[0] - cx, dy = p[1] - y.hombro;
    return [cx + dx * c - dy * n, y.hombro + dx * n + dy * c, p[2]];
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
  const tilt = Math.tan(((M.pose.hombros ?? 0) * Math.PI) / 180);
  const sway = (M.pose.columna ?? 0) * H;
  if (Math.abs(tilt) < 1e-6 && Math.abs(sway) < 1e-6) return null;
  const paso = (t) => { const c = limitar(t, 0, 1); return c * c * (3 - 2 * c); };
  return (x, yy) => {
    const wTilt = paso((y.cintura - yy) / (y.cintura - y.hombro));
    const wSway = paso((y.cadera - yy) / (y.cadera - y.menton)) ** 1.3;
    return [x + sway * wSway, yy + (x - cx) * tilt * wTilt];
  };
}
