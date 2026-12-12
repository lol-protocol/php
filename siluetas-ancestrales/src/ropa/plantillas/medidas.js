// Medidas del cuerpo vestido: a qué altura llega cada largo y qué ancho tiene un perfil a cierta altura.

import { lerp } from '../../nucleo/numeros.js';

export function yLargo(M, largo) {
  const { y, H } = M;
  if (typeof largo === 'number') return M.top + H * largo;
  switch (largo) {
    case 'pecho': return y.pecho + H * 0.01;
    case 'cintura': return y.cintura + H * 0.005;
    case 'cadera': return y.cadera + H * 0.035;
    case 'muslo-alto': return lerp(y.entrepierna, y.rodilla, 0.2);
    case 'muslo': return lerp(y.entrepierna, y.rodilla, 0.5);
    case 'rodilla': return y.rodilla - H * 0.004;
    case 'bajo-rodilla': return lerp(y.rodilla, y.tobillo, 0.22);
    case 'pantorrilla': return lerp(y.rodilla, y.tobillo, 0.55);
    case 'tobillo': return y.tobillo - H * 0.012;
    case 'suelo': return M.suelo - H * 0.004;
    default: return y.rodilla;
  }
}

/** Semiancho de un perfil (lista [x, y] de la mitad derecha) a la altura yy. */
export function anchoEn(pts, yy) {
  if (yy <= pts[0][1]) return pts[0][0];
  for (let i = 1; i < pts.length; i++) {
    if (yy <= pts[i][1]) {
      const dy = pts[i][1] - pts[i - 1][1] || 1;
      return lerp(pts[i - 1][0], pts[i][0], (yy - pts[i - 1][1]) / dy);
    }
  }
  return pts[pts.length - 1][0];
}
