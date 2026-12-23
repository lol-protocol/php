// Hoja de contacto: varias siluetas en una rejilla dentro de un solo SVG, cada una con su atuendo, su sexo y su edad al pie.
// Sirve para ver de un vistazo qué sale con unas mismas opciones (o con una lista de opciones distintas) y para comparar atuendos.

import { generarPersona, generarPersonaConRopaNueva } from '../generador/generador.js';
import { validarDetalle, validarNombres } from '../generador/validacion.js';
import { sugerencia } from '../nucleo/texto.js';
import { AGRUPAR_ID, agruparFiguras, colocarGrupos } from './grupos.js';
import { dibujarHoja } from './rejilla.js';

export const PERSONAS_MIN = 1, PERSONAS_MAX = 60;
export const COLUMNAS_MIN = 1, COLUMNAS_MAX = 12;
const PERSONAS_POR_DEFECTO = 12;
const OPCIONES_HOJA = ['semilla', 'personas', 'comun', 'columnas', 'titulo', 'etiquetas', 'agrupar', 'detalle', 'compacto'];

/** Columnas por defecto: una rejilla algo más ancha que alta. */
const columnasDe = (n) => Math.min(n, Math.ceil(Math.sqrt(n * 1.5)));

/**
 * Construye la hoja de contacto.
 * opc: { semilla (1 por defecto), personas (un entero de 1 a 60, por defecto 12: cada una con la semilla `${semilla}:${i}`; o una
 * lista de objetos con las opciones de `generarPersona` de cada una), comun (opciones de `generarPersona` para todas, que cada
 * objeto de la lista puede pisar), columnas (1 a 12; por defecto la rejilla sale algo más ancha que alta), titulo, etiquetas
 * (true por defecto: atuendo, sexo y edad al pie de cada figura), agrupar ('region' o 'epoca': junta las figuras y rotula cada grupo;
 * la época es la del año pedido o, sin año, la de mediados del traje), detalle ('minimo' por defecto, 'medio'|'alto') y compacto (true: SVG más liviano) }.
 * Devuelve { svg, personas: [{ indice, persona }], grupos: [{ titulo, indices }] (vacío sin `agrupar`), titulo, columnas, filas }.
 */
export function generarHoja(opc = {}) {
  const { semilla = 1, personas = PERSONAS_POR_DEFECTO, comun = {}, columnas, titulo, etiquetas = true, agrupar, detalle = 'minimo', compacto } = opc;
  validarNombres(opc, OPCIONES_HOJA);
  validarDetalle(detalle);
  if (typeof comun !== 'object' || comun === null || Array.isArray(comun)) throw new Error('comun debe ser un objeto con opciones de generarPersona.');
  if (titulo !== undefined && typeof titulo !== 'string') throw new Error(`titulo debe ser un texto, no ${JSON.stringify(titulo)}.`);
  if (typeof etiquetas !== 'boolean') throw new Error(`etiquetas debe ser true o false, no ${JSON.stringify(etiquetas)}.`);
  if (agrupar !== undefined && !AGRUPAR_ID.includes(agrupar)) throw new Error(`agrupar no válido: ${JSON.stringify(agrupar)}${sugerencia(agrupar, AGRUPAR_ID)}. Valores posibles: ${AGRUPAR_ID.join(', ')}.`);
  const lista = Array.isArray(personas) ? personas : null;
  const cantidad = lista ? lista.length : personas;
  if (!Number.isInteger(cantidad) || cantidad < PERSONAS_MIN || cantidad > PERSONAS_MAX) {
    throw new Error(`personas no válidas: ${lista ? `una lista de ${cantidad}` : JSON.stringify(personas)}. Debe ser un entero o una lista de ${PERSONAS_MIN} a ${PERSONAS_MAX}.`);
  }
  if (lista) lista.forEach((o, i) => { if (typeof o !== 'object' || o === null || Array.isArray(o)) throw new Error(`personas[${i}] debe ser un objeto con opciones de generarPersona.`); });
  const cols = columnas ?? columnasDe(cantidad);
  if (!Number.isInteger(cols) || cols < COLUMNAS_MIN || cols > COLUMNAS_MAX) throw new Error(`columnas no válidas: ${JSON.stringify(columnas)}. Debe ser un entero de ${COLUMNAS_MIN} a ${COLUMNAS_MAX}.`);

  const figuras = Array.from({ length: cantidad }, (_, i) => {
    const opciones = { semilla: `${semilla}:${i + 1}`, ...comun, ...(lista ? lista[i] : {}) };
    const inventada = !!(opciones.ropaNueva || opciones.estilo);
    try { return { indice: i + 1, persona: inventada ? generarPersonaConRopaNueva(opciones) : generarPersona(opciones), aMedida: !!(inventada || opciones.vestir || opciones.prendas), conAnio: opciones.anio !== undefined }; } catch (err) { throw new Error(`Figura ${i + 1}: ${err.message}`, { cause: err }); }
  });
  const { filas, grupos } = colocarGrupos(agrupar ? agruparFiguras(figuras, agrupar) : [{ titulo: null, figuras }], cols);
  const nombre = titulo ?? `Hoja de contacto de ${cantidad} ${cantidad === 1 ? 'silueta' : 'siluetas'}`;
  return {
    svg: dibujarHoja(grupos, { columnas: cols, filas, titulo: nombre, etiquetas, conGrupos: !!agrupar, detalle, compacto }),
    personas: figuras.map(({ indice, persona }) => ({ indice, persona })),
    grupos: agrupar ? grupos.map((g) => ({ titulo: g.titulo, indices: g.figuras.map((f) => f.indice) })) : [],
    titulo: nombre, columnas: cols, filas,
  };
}
