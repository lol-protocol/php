// Elige el atuendo de una persona: el pedido por id, o uno del catálogo que cumpla los filtros. Si no hay ninguno
// se afloja un filtro a la vez (clase, año, pueblo, región, edad) y se avisa de cuáles.

import { ATUENDOS_POR_ID, REGIONES } from '../../datos/catalogo/atuendos/index.js';
import { buscarAtuendos } from './consulta-catalogo.js';
import { prefijosAjenos } from './etnia-persona.js';
import { enumerar, textoDeAnio } from '../nucleo/texto.js';

/** Filtros de búsqueda de más estricto a más laxo, con lo que se afloja en cada uno (null en el primero). Sin repetidos seguidos. */
function intentosDeBusqueda(opc, { sexo, edad, anio, epoca, etnia }) {
  const regiones = opc.region ? [opc.region] : (etnia ? etnia[0].e.regiones : null);
  const prefijos = opc.region ? null : (etnia ? etnia[0].e.prefijos : null);
  // Una etnia sin trajes con su nombre usa los de su región, pero no los que otro pueblo ya reclamó con su prefijo
  // (un inuit no se viste de sami, ni un mestizo latinoamericano de criollo de las islas).
  const excluirPrefijos = !opc.region && etnia && !prefijos ? prefijosAjenos(etnia[0].e.id) : null;
  const f = (extra) => ({ regiones, prefijos, excluirPrefijos, anio, epoca, sexo, clase: opc.clase, edad, ...extra });
  const sinTiempo = { anio: undefined, epoca: undefined }, tiempo = epoca ? 'la época habitual' : 'el año';
  return [
    [f({}), null],
    [f({ clase: undefined }), 'la clase social'],
    [f(sinTiempo), tiempo],
    [f({ clase: undefined, ...sinTiempo }), `${tiempo} y la clase social`],
    [f({ prefijos: null, excluirPrefijos: null, clase: undefined, ...sinTiempo }), `${tiempo}, la clase social ni el pueblo concreto: es un atuendo de otro pueblo de la misma región`],
    [{ anio, sexo, clase: opc.clase, edad }, 'la región'],
    [{ anio, sexo, edad }, 'la región y la clase social'],
    [{ sexo, edad }, 'la región, el año y la clase social'],
    [{ sexo }, 'la edad, la región, el año ni la clase social: no hay atuendo para esa edad'],
  ].filter(([filtro], i, todos) => i === 0 || JSON.stringify(filtro) !== JSON.stringify(todos[i - 1][0]));
}

/** Si se aflojó el año, deja los atuendos de la época más cercana (un maya del 1000 se viste como el
 * noble que termina en 900 y no como el campesino que empieza en 1700). */
function masCercanosAlAnio(r, anio) {
  const lejania = (a) => (anio < a.epoca[0] ? a.epoca[0] - anio : anio > a.epoca[1] ? anio - a.epoca[1] : 0);
  const cerca = Math.min(...r.map(lejania));
  return r.filter((a) => lejania(a) === cerca);
}

/** La época de la que se viste la etnia cuando no se pide año, región ni atuendo (null si no tiene una o si se pidió algo). */
function epocaHabitual(opc, anio, etnia) {
  return anio === undefined && !opc.region && !opc.atuendo ? (etnia?.[0].e.epoca ?? null) : null;
}

/** Devuelve { atuendo, epoca, estimaciones, avisos }; `epoca` es la habitual de la etnia, si se usó. `etnia` es la lista normalizada de `normalizarEtnia` (o null). */
export function elegirAtuendo(opc, azar, { sexo, edad, anio, etnia }) {
  const estimaciones = [], avisos = [];
  let atuendo, epoca = epocaHabitual(opc, anio, etnia);
  if (opc.atuendo) {
    atuendo = ATUENDOS_POR_ID[opc.atuendo];
    if (!atuendo) throw new Error(`Atuendo desconocido: ${opc.atuendo}`);
  } else {
    const intentos = intentosDeBusqueda(opc, { sexo, edad, anio, epoca, etnia });
    for (const [filtro, relajado] of intentos) {
      let r = buscarAtuendos(filtro);
      if (r.length) {
        if (relajado && anio !== undefined && filtro.anio === undefined) r = masCercanosAlAnio(r, anio);
        atuendo = azar.elegir(r);
        if (epoca && !filtro.epoca) epoca = null; // no había nada de esa época
        if (relajado) avisos.push(`No hay atuendo que cumpla ${relajado}${etnia ? ` para ${etnia[0].e.nombre}` : ''}: se eligió «${atuendo.nombre}» (${textoDeAnio(atuendo.epoca[0])} a ${textoDeAnio(atuendo.epoca[1])}).`);
        break;
      }
    }
    if (etnia && !opc.region) estimaciones.push(`Atuendo: «${atuendo.nombre}» (${REGIONES[atuendo.region]}), elegido por ser ${enumerar(etnia.map((x) => x.e.nombre))}.`);
  }
  if (epoca) estimaciones.push(`Época: ${textoDeAnio(epoca[0])} a ${textoDeAnio(epoca[1])}, la que usa el catálogo para ${etnia[0].e.nombre} si no se pide un año.`);
  return { atuendo, epoca, estimaciones, avisos };
}
