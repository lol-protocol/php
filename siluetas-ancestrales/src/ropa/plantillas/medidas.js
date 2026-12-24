// Medidas del cuerpo vestido: a qué altura llega cada largo y qué ancho tiene un perfil a cierta altura.

import { interpolar, lerp } from '../../nucleo/numeros.js';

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
export const anchoEn = (pts, yy) => interpolar(pts, yy, 1, 0);
