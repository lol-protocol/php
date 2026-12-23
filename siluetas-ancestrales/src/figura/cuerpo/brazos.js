// Brazos del cuerpo: qué gesto hace cada uno (caído, en saludo o uno de los de `pose.brazoLibre` y `pose.manos`).
// Las coordenadas son relativas al eje (x positiva hacia afuera); `lado()` de miembros.js las espeja según el lado.

import { crearGestos } from './gestos-brazo.js';

/** Lo que puede hacer el brazo libre (`pose.brazoLibre`); 'abajo' lo deja caído. Recibe los gestos y el lado. */
const GESTOS_BRAZO_LIBRE = {
  abajo: null,
  cintura: (g, s) => g.brazoCintura(s),
  bolsillo: (g) => g.brazoBolsillo(),
  pecho: (g, s) => g.brazoPecho(s),
  espalda: (g) => g.brazoEspalda(),
  menton: (g, s) => g.brazoMenton(s),
  visera: (g, s) => g.brazoVisera(s),
  extendido: (g) => g.brazoExtendido(),
};

/** Lo que pueden hacer los dos brazos a la vez (`pose.manos`), solo sin saludo. `ladoLibre`: el que lleva la voz cantante. */
const GESTOS_MANOS = {
  juntas: (g) => g.brazoJuntas(),
  plegaria: (g) => g.brazoJuntas(true),
  cruzados: (g, s) => g.brazoCruzado(s > 0 ? 0 : 1),
  jarras: (g, s) => g.brazoCintura(s),
  espalda: (g) => g.brazoEspalda(),
  muneca: (g, s, ladoLibre) => g.brazoMuneca(s === ladoLibre ? 1 : 0),
  pecho: (g, s, ladoLibre) => g.brazoPechoCruzado(s === ladoLibre ? 1 : 0),
  abiertas: (g) => g.brazoExtendido(),
  pensativo: (g, s, ladoLibre) => (s === ladoLibre ? g.brazoMenton(s) : g.brazoSosten()),
};

/** Valores de `pose.brazoLibre` y `pose.manos` (los comprueba `generador/validacion.js`). */
export const BRAZOS_LIBRES = Object.keys(GESTOS_BRAZO_LIBRE);
export const MANOS = Object.keys(GESTOS_MANOS);

/** Gestos que quedan delante del cuerpo: por detrás no se ven ni el antebrazo ni la mano. */
const TAPADOS_POR_EL_CUERPO = ['pecho', 'juntas', 'cruzado', 'menton'];

/** El mismo gesto visto por detrás: lo que está delante del cuerpo se esconde y las manos a la espalda se ven. */
function brazoDeEspalda(brazo, g, orden) {
  if (TAPADOS_POR_EL_CUERPO.includes(brazo.tipo)) return g.brazoEspalda();
  if (brazo.tipo === 'espalda') return g.brazoMuneca(orden);
  return brazo;
}

/**
 * Devuelve { 1: brazo, '-1': brazo } con la línea central, los anchos y el gesto de la mano de cada uno.
 * `grados0`: ángulo del brazo caído; `saludoLado`/`saludoLados`: quién saluda (ver `medidas`); `deEspalda`: se ve por detrás.
 */
export function armarBrazos({ w, y, H, pose, grados0, saludoLado, saludoLados, deEspalda = false }) {
  const ladoLibre = saludoLado ? -saludoLado : 1; // el brazo que lleva la pose especial (cintura, bolsillo)
  const g = crearGestos({ w, y, H, pose });
  const anguloDe = (s) => (pose.angulos ? pose.angulos[s] : grados0);
  const brazos = {};
  // `pose.manos` ocupa los dos brazos, así que solo vale sin saludo.
  const gestoManos = saludoLados.length === 0 ? GESTOS_MANOS[pose.manos] : undefined;
  for (const s of [1, -1]) {
    const gestoLibre = s === ladoLibre ? GESTOS_BRAZO_LIBRE[pose.brazoLibre] : undefined;
    let brazo;
    if (saludoLados.includes(s)) brazo = g.brazoSaludo();
    else if (gestoManos) brazo = gestoManos(g, s, ladoLibre);
    else if (gestoLibre) brazo = gestoLibre(g, s);
    else brazo = g.brazoCaido(anguloDe(s), pose.codos[s] ?? 0, pose.munecas[s] ?? 0);
    brazos[s] = deEspalda ? brazoDeEspalda(brazo, g, s === ladoLibre ? 1 : 0) : brazo;
  }
  return brazos;
}
