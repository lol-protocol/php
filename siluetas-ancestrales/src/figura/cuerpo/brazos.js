// Brazos del cuerpo: caído, con la mano en la cintura, el pecho o el bolsillo, en saludo, juntos, cruzados, en jarras y a la espalda.
// Las coordenadas son relativas al eje (x positiva hacia afuera); `lado()` de miembros.js las espeja según el lado.

import { crearGestos } from './gestos-brazo.js';

/**
 * Devuelve { 1: brazo, '-1': brazo } con la línea central, los anchos y el gesto de la mano de cada uno.
 * `grados0`: ángulo del brazo caído; `saludoLado`/`saludoLados`: quién saluda (ver `medidas`).
 */
export function armarBrazos({ w, y, H, pose, grados0, saludoLado, saludoLados }) {
  const ladoLibre = saludoLado ? -saludoLado : 1; // el brazo que lleva la pose especial (cintura, bolsillo)
  const { brazoCaido, brazoCintura, brazoPecho, brazoJuntas, brazoCruzado, brazoBolsillo, brazoEspalda, brazoSaludo } = crearGestos({ w, y, H, pose, ladoLibre });
  const anguloDe = (s) => (pose.angulos ? pose.angulos[s] : grados0);
  const brazos = {};
  // `pose.manos` ('juntas' o 'cruzados') ocupa los dos brazos, así que solo vale sin saludo.
  const manos = saludoLados.length === 0 ? pose.manos : undefined;
  for (const s of [1, -1]) {
    if (saludoLados.includes(s)) brazos[s] = brazoSaludo();
    else if (manos === 'juntas') brazos[s] = brazoJuntas();
    else if (manos === 'plegaria') brazos[s] = brazoJuntas(true);
    else if (manos === 'jarras') brazos[s] = brazoCintura(s);
    else if (manos === 'espalda') brazos[s] = brazoEspalda();
    else if (manos === 'cruzados') brazos[s] = brazoCruzado(s > 0 ? 0 : 1);
    else if (s === ladoLibre && pose.brazoLibre === 'pecho') brazos[s] = brazoPecho();
    else if (s === ladoLibre && pose.brazoLibre === 'cintura') brazos[s] = brazoCintura();
    else if (s === ladoLibre && pose.brazoLibre === 'bolsillo') brazos[s] = brazoBolsillo();
    else if (s === ladoLibre && pose.brazoLibre === 'espalda') brazos[s] = brazoEspalda();
    else brazos[s] = brazoCaido(anguloDe(s), pose.codos[s] ?? 0, pose.munecas[s] ?? 0);
  }
  return brazos;
}
