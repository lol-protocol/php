// Plantilla `bandolera`: la correa cruzada sobre el torso y la bolsa que cuelga de ella. Lee `ancho`, `bolsa` y
// `lado`.
import { oscurecer } from '../../nucleo/color.js';
import { cinta, franja, pieza } from './formas.js';

export function bandolera(M, p, k) {
  const { H, y, cx, w } = M;
  const sg = p.lado === 'der' ? 1 : -1;
  const d = `M${cx + sg * w.cuello * 1.5} ${y.hombro}Q${cx} ${y.pecho + H * 0.05} ${cx - sg * (w.cadera + H * 0.008)} ${y.cadera + H * 0.01}`;
  const det = [cinta(d, k.principal, Math.max(4, (p.ancho ?? 0.017) * H), { contorno: oscurecer(k.principal, 0.5) })];
  if (p.bolsa) det.push(pieza(franja(cx - sg * w.cadera, 12, y.cadera, 14, y.cadera + H * 0.06), k.secundario, 1.2, 0.45));
  return { atras: [], partes: [], detalles: det };
}
