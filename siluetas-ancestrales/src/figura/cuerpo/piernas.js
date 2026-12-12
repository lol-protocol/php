// Piernas del cuerpo: la que no carga el peso se abre un poco más y gira más el pie; `abre` ensancha la postura.

import { lerp } from '../../nucleo/numeros.js';

/** Devuelve { 1: { linea, anchos, pie }, '-1': … } con la línea central de cada pierna y los datos del pie. */
export function armarPiernas({ w, y, H, suelo, pose }) {
  const baseX = (yy) => w.cadera * 0.5 + H * 0.006 * ((yy - y.cadera) / (y.tobillo - y.cadera));
  const piernaDe = (s) => {
    const libre = pose.carga !== 0 && s !== pose.carga ? 1 : 0;
    const abre = (pose.abre - 1) * H * 0.02;
    const dxTob = abre + libre * H * 0.016, dxRod = abre * 0.5 + libre * H * 0.008;
    const yMuslo = lerp(y.cadera, y.rodilla, 0.5), yPant = lerp(y.rodilla, y.tobillo, 0.35);
    return {
      linea: [
        [baseX(y.cadera), y.cadera], [baseX(yMuslo) + dxRod * 0.25, yMuslo], [baseX(y.rodilla) + dxRod, y.rodilla],
        [baseX(yPant) + (dxRod + dxTob) * 0.6, yPant], [baseX(y.tobillo) + dxTob, y.tobillo],
      ],
      anchos: [w.muslo * 1.05, w.muslo * 0.9, w.rodilla, w.pantorrilla, w.tobillo],
      pie: { x: baseX(y.tobillo) + dxTob + H * 0.004, y0: y.tobillo, y1: suelo, ancho: H * 0.021 + w.tobillo * 0.7, largo: H * 0.045, giro: pose.giro * (libre ? 1.35 : 1) },
    };
  };
  const piernas = { 1: piernaDe(1), '-1': piernaDe(-1) };
  return piernas;
}
