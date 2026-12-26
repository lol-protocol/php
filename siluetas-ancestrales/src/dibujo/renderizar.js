// Dibuja una persona descrita por `generarPersona` como SVG.
//
// Sin bordes: el volumen sale de degradados propios de cada color (luz desde arriba a la izquierda, sombra y calor
// en el lado opuesto) y de sombras suaves que cada capa proyecta sobre las de abajo (la manga sobre el torso, la
// cabeza sobre el cuello, el pelo sobre la frente). Cada forma se define una vez y se reutiliza con <use>.

import { medidas } from '../figura/cuerpo/cuerpo.js';
import { geometriaCabeza, PEINADOS, BARBAS, TOCADOS } from '../figura/cabeza/cabeza.js';
import { PLANTILLAS } from '../ropa/plantillas/index.js';
import { prendasDeEspalda } from '../figura/espalda.js';
import { crearPintor } from './pintor.js';
import { capasDetras, capasPiel, capasRopa, capaSaludo, capaBrazosAlFrente, capasCabeza, capaManoEnCabeza } from './capas.js';
import { ensamblarSvg } from './ensamblar.js';
import { CAMPOS_DESCRIPTIVOS, compactar, contexto, hashCorto } from './elementos-svg.js';
import { dibujarConColores, validarPersona } from './validar-persona.js';
import { rotarRuta } from '../nucleo/rutas.js';
import { propio } from '../nucleo/tablas.js';
import { validarNombres } from '../generador/validacion.js';
import { validarObjeto } from '../generador/comprobaciones.js';
export { compactar } from './elementos-svg.js';

/** Devuelve el SVG (texto) de la persona descrita. `opciones.compacto` da la versión liviana (ver `compactar`). */
export function renderizar(persona, opciones = {}) {
  validarObjeto(opciones);
  if (persona === null || typeof persona !== 'object') throw new Error('renderizar necesita la persona que devuelve generarPersona.');
  const nivel = opciones.detalle ?? persona.detalle ?? 'medio';
  const contorno = opciones.contorno ?? persona.contorno ?? 'ninguno'; // 'ninguno' | 'suave'
  const fondo = opciones.fondo ?? persona.fondo ?? 'ninguno';
  const vista = opciones.vista ?? persona.vista ?? 'frente';
  validarNombres(opciones, ['detalle', 'fondo', 'contorno', 'vista', 'compacto']);
  validarPersona(persona, { detalle: nivel, contorno, vista, fondo });
  const M = medidas({ ...persona.cuerpo, vista });
  const G = geometriaCabeza(M, persona.rostro);
  const piel = persona.piel;
  const { cx } = M;
  const espalda = vista === 'espalda';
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
    const f = propio(PLANTILLAS, pr.plantilla);
    if (!f) throw new Error(`Plantilla desconocida: ${pr.plantilla}`);
    return { ...pr, r: dibujarConColores(`Prenda «${pr.id ?? pr.plantilla}»`, pr.colores, () => f(M, pr.params ?? {}, pr.colores, ctx)) };
  });

  // --- Cabello, barba y tocado ---
  const colorPelo = persona.cabello?.color ?? '#3b2a20';
  const peinado = (PEINADOS[persona.cabello?.estilo] ?? PEINADOS.calvo)(G, colorPelo);
  const barba = (BARBAS[persona.barba?.estilo] ?? BARBAS.ninguna)(G, persona.barba?.color ?? colorPelo).flat();
  const { tocado } = persona;
  const toc = tocado ? dibujarConColores(`Tocado «${tocado.id}»`, tocado.colores, () => (TOCADOS[tocado.id] ?? TOCADOS.ninguno)(G, tocado.colores)) : { atras: [], frente: [] };

  const sp = { fill: piel };
  const E = { M, G, persona, piel, espalda, prendas, peinado, barba, toc, girar, giraLista, sp, capa, detalles, figuras, colorPelo };
  const cuerpo = capasDetras(E) + capasPiel(E) + capasRopa(E) + capaSaludo(E) + capaBrazosAlFrente(E) + capasCabeza(E) + capaManoEnCabeza(E);

  const svg = ensamblarSvg({ persona, M, cuerpo, pref, espalda, plano, fondo, ctx, degradados, caminos, idsSilueta });
  return opciones.compacto ? compactar(svg) : svg;
}


