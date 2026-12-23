// Las capas de la figura, de atrás hacia adelante. Cada función recibe la escena `E` que arma `renderizar`
// ({ M, G, persona, piel, espalda, prendas, peinado, barba, toc, girar, giraLista, sp, capa, detalles, figuras, colorPelo }) y devuelve el
// texto SVG de su capa.

import { trazoTorso, trazoBrazo, trazoPierna, trazoMano, trazoPie, trazoCuello, trazoAntebrazo } from '../figura/cuerpo/cuerpo.js';
import { trazoCabeza, trazoOrejas, rasgosRostro } from '../figura/cabeza/cabeza.js';
import { ORDEN_RANURAS, finManga } from '../ropa/plantillas/index.js';
import { escapar } from '../nucleo/texto.js';

/** Detrás: capas, cabello largo y tocado trasero. */
export function capasDetras(E) {
  const { espalda, prendas, peinado, toc, girar, capa, detalles, figuras } = E;
  let cuerpo = '';
  // 1. Detrás: capas, cabello largo, tocado trasero
  for (const p of prendas.filter((q) => q.r.atras?.length)) {
    cuerpo += capa(p.r.atras.filter((s) => !s.atras));
    cuerpo += detalles(p.r.atras.filter((s) => s.atras));
  }
  cuerpo += figuras(toc.atras, 'tela', girar);
  if (!espalda) cuerpo += figuras(peinado.atras, 'pelo', girar);
  return cuerpo;
}

/** Piel: piernas y pies, torso, brazos, manos y cuello, cada uno proyectando su sombra sobre lo anterior. */
export function capasPiel(E) {
  const { M, capa, sp } = E;
  let cuerpo = '';
  // 2. Piel: piernas y pies, torso, brazos, manos y cuello, cada uno proyectando su sombra sobre lo anterior
  const brazosPiel = [1, -1].map((s) => ({ d: trazoBrazo(M, s), ...sp }));
  const manosPiel = [1, -1].filter((s) => !M.saludoLados.includes(s)).flatMap((s) => trazoMano(M, s).map((d) => ({ d, ...sp })));
  cuerpo += capa([...[1, -1].map((s) => ({ d: trazoPierna(M, s), ...sp })), ...[1, -1].map((s) => ({ d: trazoPie(M, s), ...sp }))], 'piel');
  cuerpo += capa([{ d: trazoTorso(M), ...sp }], 'piel');
  for (const b of brazosPiel) cuerpo += capa([b], 'piel');
  cuerpo += capa(manosPiel, 'piel');
  cuerpo += capa([{ d: trazoCuello(M), ...sp }], 'piel');
  return cuerpo;
}

/** Ropa por ranura; las mangas proyectan su propia sombra sobre el torso. */
export function capasRopa(E) {
  const { prendas, capa, detalles } = E;
  let cuerpo = '';
  // 3. Ropa por ranura; las mangas proyectan su propia sombra sobre el torso
  const ordenadas = prendas.slice().sort((a, b) => (ORDEN_RANURAS[a.ranura] ?? 50) - (ORDEN_RANURAS[b.ranura] ?? 50));
  for (const p of ordenadas) {
    cuerpo += `<g data-prenda="${escapar(p.id)}">`;
    let lote = [];
    for (const pieza of p.r.partes) {
      if (pieza.proyecta) { cuerpo += capa(lote); lote = []; cuerpo += capa([pieza]); } else lote.push(pieza);
    }
    cuerpo += capa(lote);
    cuerpo += detalles(p.r.detalles);
    cuerpo += '</g>';
  }
  return cuerpo;
}

/** Mano en saludo: encima de la ropa para que ni mangas ni mantos la tapen. */
export function capaSaludo(E) {
  const { M, prendas, capa, sp } = E;
  let cuerpo = '';
  // 3b. Mano en saludo: encima de la ropa para que ni mangas ni mantos la tapen.
  for (const lado of M.saludoLados) {
    const piezas = [];
    if (prendas.some((p) => p.ranura === 'capa')) {
      const finMax = Math.max(M.y.codo, ...prendas.filter((p) => p.params?.manga && p.params.manga !== 'sin').map((p) => finManga(M, p.params.manga)));
      if (finMax < M.y.muneca - 2) piezas.push({ d: trazoAntebrazo(M, lado, finMax), ...sp });
    }
    for (const d of trazoMano(M, lado)) piezas.push({ d, ...sp });
    cuerpo += `<g data-saludo="${lado === -1 ? 'derecha' : 'izquierda'}">${capa(piezas, 'piel')}</g>`;
  }
  return cuerpo;
}

/** Antebrazos (desde donde acaban las mangas) y manos de los brazos cuyo gesto está en `tipos`, para ponerlos encima de la ropa. */
function brazosEncima(E, tipos) {
  const { M, prendas, capa, sp } = E;
  const lados = [1, -1].filter((s) => tipos.includes(M.brazos[s].tipo));
  if (!lados.length) return '';
  const finMangas = prendas.filter((p) => p.params?.manga && p.params.manga !== 'sin').map((p) => finManga(M, p.params.manga));
  const piezas = [];
  for (const s of lados) {
    const desde = finMangas.length ? Math.max(M.y.codo, ...finMangas) : M.brazos[s].u[0];
    if (desde < M.brazos[s].u[M.brazos[s].u.length - 1] - 2) piezas.push({ d: trazoAntebrazo(M, s, desde), ...sp });
    for (const d of trazoMano(M, s)) piezas.push({ d, ...sp });
  }
  return capa(piezas, 'piel');
}

/** Brazos al frente (mano en el pecho, manos juntas, brazos cruzados, palma extendida): van encima de la ropa, que si no los taparía. */
export function capaBrazosAlFrente(E) {
  // 3c. De espalda, la mano de visera queda detrás de la cabeza, así que se dibuja aquí, antes que ella.
  const brazos = brazosEncima(E, ['pecho', 'juntas', 'cruzado', 'extendido', ...(E.espalda ? ['visera'] : [])]);
  return brazos && `<g data-brazos-frente="true">${brazos}</g>`;
}

/** Mano en el mentón o de visera: encima de la cabeza, la barba y el tocado. */
export function capaManoEnCabeza(E) {
  const brazos = E.espalda ? '' : brazosEncima(E, ['menton', 'visera']);
  return brazos && `<g data-mano-cabeza="true">${brazos}</g>`;
}

/** Cabeza: orejas, cabeza, rasgos, barba, peinado y tocado. */
export function capasCabeza(E) {
  const { colorPelo, G, persona, piel, espalda, peinado, barba, toc, girar, giraLista, capa, detalles, figuras, sp } = E;
  let cuerpo = '';
  // 4. Cabeza
  const cabezaPieza = { d: trazoCabeza(G), ...sp };
  const orejas = trazoOrejas(G).map((d) => ({ d, ...sp }));
  cuerpo += capa(giraLista([...orejas, cabezaPieza]), 'piel');
  if (espalda) {
    // Por detrás no hay rostro ni barba: el pelo cubre toda la cabeza (la calva deja ver la piel) y el pelo largo cae sobre la ropa.
    const calvo = persona.cabello?.estilo === 'calvo';
    cuerpo += capa(giraLista([{ d: trazoCabeza(G), fill: calvo ? piel : colorPelo }]), calvo ? 'piel' : 'pelo');
    cuerpo += figuras(peinado.atras, 'pelo', girar);
  } else {
    if (persona.rostro?.rasgos) cuerpo += detalles(giraLista(rasgosRostro(G, piel)));
    cuerpo += figuras(barba, 'pelo', girar);
  }
  cuerpo += figuras(peinado.frente, 'pelo', girar);
  cuerpo += figuras(toc.frente, 'tela', girar);
  return cuerpo;
}
