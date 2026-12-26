// Viste a la persona: la paleta del atuendo, las prendas con sus colores y los conjuntos. Con `vestir` las prendas
// se eligen una por una; con `prendas` se usan tal cual.

import { PRENDAS_POR_ID } from '../../datos/catalogo/prendas/index.js';
import { coloresDePrenda, distinguirCapas, enlazarConjuntos, variarParams } from './colores-de-prenda.js';
import { paletaDeAtuendo } from './paleta.js';
import { listaDeVestir } from './validacion.js';
import { propio } from '../nucleo/tablas.js';

/** Devuelve { prendas, ids, vestirReal, pal, nombresPaleta, anioRopa, avisos }. `anio` es el año pedido y `epoca` la habitual de la etnia (pueden faltar). */
export function armarVestuario(opc, atuendo, azar, { anio, epoca }) {
  const avisos = [];
  // Sin año, los tintes son los de mediados del traje (o de la parte del traje que cae en la época habitual).
  const desde = Math.max(atuendo.epoca[0], epoca?.[0] ?? -Infinity), hasta = Math.min(atuendo.epoca[1], epoca?.[1] ?? Infinity);
  const anioPaleta = anio ?? Math.round((desde + hasta) / 2);
  const paletaAtuendo = paletaDeAtuendo(atuendo, azar.hijo('paleta'), anioPaleta);
  const pal = opc.paleta ? { ...paletaAtuendo.colores, ...opc.paleta } : paletaAtuendo.colores; // lo que falte sale del atuendo
  const nombresPaleta = opc.paleta ? null : paletaAtuendo.nombres;
  const paletaIds = paletaAtuendo.ids;
  // Solo si se pidió un año: sin él se usa el punto medio de la época, y avisar de ese año, que nadie eligió, es ruido.
  if (anio !== undefined && !opc.paleta && !opc.prendas) avisos.push(...paletaAtuendo.avisos);
  const az = azar.hijo('prendas');
  const variacion = opc.variacion ?? 0.5;
  // `vestir`: prendas elegidas una por una (lista de ids o { ranura: id }); los colores salen del catálogo de cada prenda.
  let ids = atuendo.prendas.slice();
  const vestir = opc.vestir ? listaDeVestir(opc.vestir).filter(Boolean) : null;
  if (vestir && !vestir.length) avisos.push('Sin prendas elegidas: se usó el atuendo.');
  if (vestir && vestir.length) {
    ids = vestir.slice();
    for (const id of ids) if (!propio(PRENDAS_POR_ID, id)) throw new Error(`Prenda desconocida: ${id}`);
    const porRanura = {};
    for (const id of ids) { const r = PRENDAS_POR_ID[id].ranura; (porRanura[r] ||= []).push(id); }
    for (const [r, l] of Object.entries(porRanura)) if (l.length > 1 && !['accesorio', 'cuello'].includes(r)) avisos.push(`Hay ${l.length} prendas en la ranura «${r}» (${l.join(', ')}): se dibujan superpuestas.`);
  }
  if (opc.calzado) ids = ids.filter((id) => PRENDAS_POR_ID[id].ranura !== 'calzado').concat(opc.calzado);
  const vestirReal = !!vestir && vestir.length > 0;
  const usarPerfiles = !opc.paleta && opc.colores !== 'atuendo';
  const idsPaleta = opc.paleta ? {} : paletaIds;
  const preferidos = Object.values(atuendo.paleta).flat();
  const ctxColor = { azar: az.hijo('colores'), anio: opc.anio ?? anioPaleta, usarPerfiles, idsPaleta, preferidos, libre: vestirReal && !opc.paleta && opc.colores !== 'atuendo' };
  const prendas = opc.prendas ?? ids.map((id) => {
    const pr = propio(PRENDAS_POR_ID, id);
    if (!pr) throw new Error(`Prenda desconocida en ${atuendo.id}: ${id}`);
    const { k, info } = coloresDePrenda(pr, pal, ctxColor);
    return { id, nombre: pr.nombre, ranura: pr.ranura, plantilla: pr.plantilla, params: variarParams(pr.params, az, variacion), colores: k, colorInfo: info };
  });
  if (!opc.prendas) { enlazarConjuntos(prendas, az.hijo('conjuntos')); if (!vestirReal) distinguirCapas(prendas, pal); }
  return { prendas, ids, vestirReal, pal, nombresPaleta, anioRopa: anioPaleta, avisos };
}
