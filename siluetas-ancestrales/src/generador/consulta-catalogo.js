// Consulta del catálogo de atuendos.
import { CABELLOS, PIELES } from '../../datos/catalogo/colores/pieles-cabellos.js';
import { TINTES } from '../../datos/catalogo/colores/tintes.js';
import { PRENDAS } from '../../datos/catalogo/prendas/index.js';
import { ATUENDOS } from '../../datos/catalogo/atuendos/index.js';
import { BARBAS, PEINADOS, TOCADOS } from '../figura/cabeza/cabeza.js';
import { PATRONES_ID } from '../nucleo/patrones.js';
import { ETNIAS } from '../../datos/catalogo/etnias/index.js';
import { PERFILES } from '../../datos/catalogo/colores/perfiles.js';
import { REGIONES } from '../../datos/catalogo/atuendos/index.js';

const contiene = (epoca, anio) => anio === undefined || anio === null || (anio >= epoca[0] && anio <= epoca[1]);

/** Prendas que solo se usan de adulto (armadura, toga, hábito, sotana, estola…). */
const SOLO_ADULTO = new Set(['lorica-segmentata', 'lorica-escamas', 'pteruges', 'toga', 'toga-praetexta', 'stola', 'habito-monje', 'sotana', 'sobrepelliz', 'cuerda-franciscana', 'escapulario', 'casaca', 'frac', 'saco-terno', 'saco-cruzado', 'traje-sastre', 'vestido-novia', 'vestido-luto']);

/** Edades de un atuendo: las que declara, o desde los 16 si lleva una prenda de adulto, o todas. */
export function edadesDe(a) {
  if (a.edades) return a.edades;
  return a.prendas.some((id) => SOLO_ADULTO.has(id)) ? [16, 100] : [2, 100];
}

const INFANTIL_MAX = 12;

const esInfantil = (a) => a.edades && a.edades[1] <= INFANTIL_MAX;

const MAYOR_MIN = 65;

const esMayor = (a) => a.edades && a.edades[0] >= MAYOR_MIN;

/**
 * Atuendos que cumplen los filtros: { region, anio, sexo, clase, edad }. `excluirPrefijos` quita los atuendos cuyo id empieza con alguno de esos prefijos. Con `edad`: no salen los de adulto para un niño
 * ni los infantiles ni los de mayores para un adulto; hasta los 12 años se prefieren los infantiles si los hay, y desde los 65 los de personas mayores.
 */
export function buscarAtuendos({ region, regiones, prefijos, excluirPrefijos, anio, sexo, clase, edad } = {}) {
  const rs = regiones ?? (region ? [region] : null);
  const r = ATUENDOS.filter((a) =>
    (!rs || rs.includes(a.region)) && (!prefijos || prefijos.some((p) => a.id.startsWith(p))) && (!excluirPrefijos || !excluirPrefijos.some((p) => a.id.startsWith(p))) && contiene(a.epoca, anio) && (!sexo || a.sexo === sexo) && (!clase || a.clase === clase)
    && (edad === undefined || edad === null || (edad >= edadesDe(a)[0] && edad <= edadesDe(a)[1])));
  if (edad !== undefined && edad !== null && edad <= INFANTIL_MAX) {
    const ninos = r.filter(esInfantil);
    if (ninos.length) return ninos;
  }
  if (edad !== undefined && edad !== null && edad >= MAYOR_MIN) {
    const mayores = r.filter(esMayor);
    if (mayores.length) return mayores;
  }
  return r;
}

export function listarRegiones() { return { ...REGIONES }; }

export function listarCatalogo() {
  return { perfilesDeColor: Object.keys(PERFILES).length, atuendos: ATUENDOS.length, prendas: PRENDAS.length, tintes: TINTES.length, pieles: PIELES.length, cabellos: CABELLOS.length,
    etnias: ETNIAS.length, peinados: Object.keys(PEINADOS).length, barbas: Object.keys(BARBAS).length, tocados: Object.keys(TOCADOS).length, patrones: PATRONES_ID.length };
}

// ---------- Paletas ----------

export const disponible = (t, anio) => anio === undefined || (anio >= t.desde && anio <= t.hasta);
