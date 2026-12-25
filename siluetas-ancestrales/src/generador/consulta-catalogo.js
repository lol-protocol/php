// Consulta del catálogo de atuendos.
import { CABELLOS, PIELES } from '../../datos/catalogo/colores/pieles-cabellos.js';
import { TINTES } from '../../datos/catalogo/colores/tintes.js';
import { PRENDAS } from '../../datos/catalogo/prendas/index.js';
import { ATUENDOS, REGIONES } from '../../datos/catalogo/atuendos/index.js';
import { BARBAS, PEINADOS, TOCADOS } from '../figura/cabeza/cabeza.js';
import { PATRONES_ID } from '../nucleo/patrones.js';
import { ETNIAS } from '../../datos/catalogo/etnias/index.js';
import { PERFILES } from '../../datos/catalogo/colores/perfiles.js';
import { enEpoca } from '../nucleo/numeros.js';
import { validarNombres } from './validacion.js';
import { INFANCIA_MAX, VEJEZ_MIN } from '../nucleo/edades.js';

/** Prendas que solo se usan de adulto (armadura, toga, hábito, sotana, estola…). */
const SOLO_ADULTO = new Set(['lorica-segmentata', 'lorica-escamas', 'pteruges', 'toga', 'toga-praetexta', 'stola', 'habito-monje', 'sotana', 'sobrepelliz', 'cuerda-franciscana', 'escapulario', 'casaca', 'frac', 'saco-terno', 'saco-cruzado', 'traje-sastre', 'vestido-novia', 'vestido-luto']);

/** Edades de un atuendo: las que declara, o desde los 16 si lleva una prenda de adulto, o todas. */
export function edadesDe(a) {
  if (a.edades) return a.edades;
  return a.prendas.some((id) => SOLO_ADULTO.has(id)) ? [16, 100] : [2, 100];
}

export const esInfantil = (a) => !!a.edades && a.edades[1] <= INFANCIA_MAX;
export const esMayor = (a) => !!a.edades && a.edades[0] >= VEJEZ_MIN;

const FILTROS = ['region', 'regiones', 'prefijos', 'excluirPrefijos', 'anio', 'epoca', 'sexo', 'clase', 'edad'];

/**
 * Atuendos que cumplen los filtros: { region, regiones, prefijos, excluirPrefijos, anio, epoca, sexo, clase, edad }.
 * `prefijos` deja los atuendos cuyo id empieza con alguno de ellos y `excluirPrefijos` los quita. `epoca` ([desde, hasta]) deja los que se usaron en algún momento de ella. Con `edad` no salen los de
 * adulto para un niño, ni los infantiles o los de mayores para un adulto; hasta los 12 años se prefieren los infantiles, y
 * desde los 65 los de personas mayores, si los hay.
 */
export function buscarAtuendos(filtro = {}) {
  validarNombres(filtro, FILTROS);
  const { region, regiones, prefijos, excluirPrefijos, anio, epoca, sexo, clase, edad } = filtro;
  const enRegiones = regiones ?? (region ? [region] : null);
  const conEdad = edad !== undefined && edad !== null;
  const empieza = (a, lista) => lista.some((p) => a.id.startsWith(p));
  const enEdad = (a) => { const [minima, maxima] = edadesDe(a); return edad >= minima && edad <= maxima; };
  const hallados = ATUENDOS.filter((a) => (!enRegiones || enRegiones.includes(a.region))
    && (!prefijos || empieza(a, prefijos))
    && (!excluirPrefijos || !empieza(a, excluirPrefijos))
    && enEpoca(a.epoca, anio)
    && (!epoca || (a.epoca[0] <= epoca[1] && a.epoca[1] >= epoca[0]))
    && (!sexo || a.sexo === sexo)
    && (!clase || a.clase === clase)
    && (!conEdad || enEdad(a)));
  if (!conEdad) return hallados;
  const deSuEdad = hallados.filter(edad <= INFANCIA_MAX ? esInfantil : esMayor);
  return deSuEdad.length ? deSuEdad : hallados;
}

export function listarRegiones() { return { ...REGIONES }; }

export function listarCatalogo() {
  return { perfilesDeColor: Object.keys(PERFILES).length, atuendos: ATUENDOS.length, prendas: PRENDAS.length, tintes: TINTES.length, pieles: PIELES.length, cabellos: CABELLOS.length,
    etnias: ETNIAS.length, peinados: Object.keys(PEINADOS).length, barbas: Object.keys(BARBAS).length, tocados: Object.keys(TOCADOS).length, patrones: PATRONES_ID.length };
}

// ---------- Paletas ----------

/** Si un tinte existía en ese año (o no se pidió año). */
export const disponible = (t, anio) => enEpoca([t.desde, t.hasta], anio);
