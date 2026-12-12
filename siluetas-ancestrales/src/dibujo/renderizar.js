// Dibuja una persona descrita por `generarPersona` como SVG.
//
// Sin bordes: el volumen sale de degradados propios de cada color (luz desde arriba a la izquierda, sombra y calor
// en el lado opuesto) y de sombras suaves que cada capa proyecta sobre las de abajo (la manga sobre el torso, la
// cabeza sobre el cuello, el pelo sobre la frente). Cada forma se define una vez y se reutiliza con <use>.

import { LIENZO, medidas } from '../figura/cuerpo/cuerpo.js';
import { geometriaCabeza, PEINADOS, BARBAS, TOCADOS } from '../figura/cabeza/cabeza.js';
import { PLANTILLAS } from '../ropa/plantillas/index.js';
import { prendasDeEspalda } from '../figura/espalda.js';
import { num } from '../nucleo/numeros.js';
import { escapar } from '../nucleo/texto.js';
import { crearPintor } from './pintor.js';
import { capasDetras, capasPiel, capasRopa, capaSaludo, capaBrazosAlFrente, capasCabeza } from './capas.js';
import { definicionesBase } from './definiciones.js';
import { CAMPOS_DESCRIPTIVOS, compactar, contexto, hashCorto, rotarRuta, validarPersona } from './ayudas.js';
export { compactar } from './ayudas.js';

/** Devuelve el SVG (texto) de la persona descrita. `opciones.compacto` da la versión liviana (ver `compactar`). */
export function renderizar(persona, opciones = {}) {
  validarPersona(persona);
  const nivel = opciones.detalle ?? persona.detalle ?? 'medio';
  const contorno = opciones.contorno ?? persona.contorno ?? 'ninguno'; // 'ninguno' | 'suave'
  validarPersona(persona);
  const fondo = opciones.fondo ?? persona.fondo ?? 'ninguno';
  const M = medidas(persona.cuerpo);
  const G = geometriaCabeza(M, persona.rostro);
  const piel = persona.piel;
  const { cx } = M;
  const espalda = (opciones.vista ?? persona.vista) === 'espalda';
  const plano = nivel === 'minimo';

  // --- Formas, degradados y sombras ---
  // Las formas y el recorte son propios de cada figura: llevan un prefijo derivado de su contenido.
  const pref = `x${hashCorto(JSON.stringify(espalda ? [persona, nivel, contorno, 'espalda'] : [persona, nivel, contorno], (k, v) => (CAMPOS_DESCRIPTIVOS.has(k) ? undefined : v)))}`;
  const ctx = contexto(pref);
  const { capa, detalles, figuras, caminos, idsSilueta, degradados } = crearPintor({ M, pref, espalda, nivel, contorno });

  // --- Pose de la cabeza: se giran las formas (no un grupo) para que sombras y recortes sigan coincidiendo ---
  const angCabeza = M.pose.cabeza ?? 0;
  const girar = Math.abs(angCabeza) > 0.05 ? (d) => rotarRuta(d, angCabeza, cx, M.y.hombro) : null;
  const giraLista = (l) => (girar ? l.map((s) => ({ ...s, d: girar(s.d) })) : l);

  // --- Prendas ---
  const prendas = (espalda ? prendasDeEspalda(persona.prendas) : persona.prendas).map((pr) => {
    const f = PLANTILLAS[pr.plantilla];
    if (!f) throw new Error(`Plantilla desconocida: ${pr.plantilla}`);
    return { ...pr, r: f(M, pr.params ?? {}, pr.colores, ctx) };
  });

  // --- Cabello, barba y tocado ---
  const colorPelo = persona.cabello?.color ?? '#3b2a20';
  const peinado = (PEINADOS[persona.cabello?.estilo] ?? PEINADOS.calvo)(G, colorPelo);
  const barba = (BARBAS[persona.barba?.estilo] ?? BARBAS.ninguna)(G, persona.barba?.color ?? colorPelo).flat();
  const toc = persona.tocado ? (TOCADOS[persona.tocado.id] ?? TOCADOS.ninguno)(G, persona.tocado.colores) : { atras: [], frente: [] };

  const sp = { fill: piel };
  const E = { M, G, persona, piel, espalda, prendas, peinado, barba, toc, girar, giraLista, sp, capa, detalles, figuras, colorPelo };
  const cuerpo = capasDetras(E) + capasPiel(E) + capasRopa(E) + capaSaludo(E) + capaBrazosAlFrente(E) + capasCabeza(E);

  // --- Sombra en el suelo ---
  const suelo = plano ? '' : `<ellipse cx="${cx}" cy="${LIENZO.suelo + 1}" rx="${num(M.H * 0.2)}" ry="${num(M.H * 0.017)}" fill="url(#${pref}-su)"/>`;

  const inclina = M.pose.inclinacion ?? 0;
  const defs = [
    ...definicionesBase(pref, espalda),
    ...degradados.values(),
    ...ctx.defs.values(),
    ...caminos,
    `<clipPath id="${pref}s">${idsSilueta.map((id) => `<use href="#${id}"/>`).join('')}</clipPath>`,
  ].join('');
  const bg = fondo && fondo !== 'ninguno' ? `<rect width="${LIENZO.ancho}" height="${LIENZO.alto}" fill="${escapar(fondo)}"/>` : '';
  const titulo = persona.titulo ? `<title>${escapar(persona.titulo)}</title>` : '';
  const desc = persona.descripcion ? `<desc>${escapar(persona.descripcion)}${espalda ? ' Vista de espalda.' : ''}</desc>` : '';
  const figura0 = Math.abs(inclina) > 0.02 ? `<g transform="rotate(${num(inclina)} ${cx} ${LIENZO.suelo})">${cuerpo}</g>` : cuerpo;
  // De espalda la figura es la del frente reflejada: su mano derecha queda a la derecha de quien mira.
  const figura = espalda ? `<g data-vista="espalda" transform="translate(${LIENZO.ancho} 0) scale(-1 1)">${suelo}${figura0}</g>` : figura0;
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${LIENZO.ancho} ${LIENZO.alto}" role="img">${titulo}${desc}<defs>${defs}</defs>${bg}${espalda ? '' : suelo}${figura}</svg>`;
  return opciones.compacto ? compactar(svg) : svg;
}


