// Validación de las opciones que recibe el generador. Un valor mal escrito (`sexo: 'z'`, `peinado: 'corot'`,
// `edad: 150`) lanza un Error que dice qué valores hay, en vez de caer en silencio en uno por defecto o
// fallar más adelante con un mensaje que no ayuda. Es la misma forma que ya usan `etnia` y `atuendo`.

import { mostrar } from '../nucleo/texto.js';
import { PIELES, CABELLOS } from '../../datos/catalogo/colores/pieles-cabellos.js';
import { PRENDAS } from '../../datos/catalogo/prendas/index.js';
import { REGIONES } from '../../datos/catalogo/atuendos/index.js';
import { PEINADOS_ID, TOCADOS_ID } from '../figura/cabeza/cabeza.js';
import { CORPULENCIAS, EDAD_MIN, EDAD_MAX, ALTURA_MIN, ALTURA_MAX, CORPULENCIA_MIN, CORPULENCIA_MAX } from '../figura/cuerpo/cuerpo.js';
import { esHex } from '../nucleo/color.js';
import { enLista, hexOId, numero, validarNombres, validarObjetoPrenda } from './comprobaciones.js';
import { BARBAS_ID } from '../figura/cabeza/barbas.js';
import { validarPosturaYPose } from './validar-pose.js';

export { validarNombres };
export const SEXOS = ['f', 'm'];
export const LETRAS_PALETA = ['A', 'B', 'C', 'D'];
/** `vestir` es una lista de ids o un objeto { ranura: id }: aquí siempre como lista. */
export const listaDeVestir = (vestir) => (Array.isArray(vestir) ? vestir : Object.values(vestir));

/** Un texto o un número: un objeto daría la misma figura para cualquier objeto. */
export function validarSemilla(semilla) {
  if (semilla !== undefined && typeof semilla !== 'string' && !Number.isFinite(semilla)) throw new Error(`Semilla no válida: ${mostrar(semilla)}. Debe ser un número o un texto.`);
}

const DETALLES = ['minimo', 'medio', 'alto'];
/** Comprueba el nivel de detalle; `campo` es el nombre con el que sale en el error. */
export const validarDetalle = (valor, campo = 'detalle') => enLista(campo, valor, DETALLES);

const ESTILOS_ROPA_NUEVA = ['sobrio', 'trabajo', 'festivo', 'ceremonial'];
const ESQUEMAS = ['analogo', 'complementario', 'triada', 'monocromo', 'tierra', 'festivo'];
/** Sexo, edad y medidas; la postura, el saludo y la pose, en validar-pose.js. */
function validarCuerpo(opc) {
  if (opc.sexo !== undefined) enLista('Sexo', opc.sexo, SEXOS);
  if (opc.edad !== undefined) numero('Edad', opc.edad, EDAD_MIN, EDAD_MAX, ' años');
  if (opc.altura !== undefined) numero('Altura', opc.altura, ALTURA_MIN, ALTURA_MAX, ' cm');
  if (opc.corpulencia !== undefined) {
    if (typeof opc.corpulencia === 'number') numero('Corpulencia', opc.corpulencia, CORPULENCIA_MIN, CORPULENCIA_MAX);
    else enLista('Corpulencia', opc.corpulencia, Object.keys(CORPULENCIAS));
  }
  validarPosturaYPose(opc);
}

/** Detalle, vista y contorno: lo que también se le puede pedir a `renderizar`. */
export function validarDibujo({ detalle, vista, contorno, fondo }) {
  if (fondo !== undefined && fondo !== null && !['', 'ninguno'].includes(fondo) && !esHex(fondo)) throw new Error(`Fondo no válido: ${mostrar(fondo)}. Debe ser #rrggbb o 'ninguno'.`);
  if (detalle !== undefined) validarDetalle(detalle, 'Detalle');
  if (vista !== undefined) enLista('Vista', vista, ['frente', 'espalda']);
  if (contorno !== undefined) enLista('Contorno', contorno, ['ninguno', 'suave']);
}

export const validarAnio = (anio) => numero('Año', anio, -100000, 3000);

const CLASES = ['baja', 'media', 'alta'];
const FILTROS = ['region', 'regiones', 'prefijos', 'excluirPrefijos', 'anio', 'epoca', 'sexo', 'clase', 'edad'];

/** Los filtros de `buscarAtuendos`. Uno con `null` o sin dar no filtra. */
export function validarFiltro(filtro) {
  validarNombres(filtro, FILTROS);
  const dado = (k) => filtro[k] !== undefined && filtro[k] !== null;
  const textos = (k) => { if (dado(k) && !(Array.isArray(filtro[k]) && filtro[k].every((x) => typeof x === 'string'))) throw new Error(`${k} debe ser una lista de textos, no ${mostrar(filtro[k])}.`); };
  if (dado('sexo')) enLista('Sexo', filtro.sexo, SEXOS);
  if (dado('clase')) enLista('Clase', filtro.clase, CLASES);
  if (dado('region')) enLista('Región', filtro.region, Object.keys(REGIONES));
  ['regiones', 'prefijos', 'excluirPrefijos'].forEach(textos);
  if (dado('regiones')) filtro.regiones.forEach((r) => enLista('Región', r, Object.keys(REGIONES)));
  if (dado('anio')) validarAnio(filtro.anio);
  if (dado('epoca')) {
    if (!Array.isArray(filtro.epoca) || filtro.epoca.length !== 2) throw new Error(`epoca debe ser [desde, hasta], no ${mostrar(filtro.epoca)}.`);
    filtro.epoca.forEach(validarAnio);
  }
  if (dado('edad')) numero('Edad', filtro.edad, 0, 130);
}

/** Lo que se pide del dibujo, la clase, el año y la región. */
function validarEscena(opc) {
  validarDibujo(opc);
  if (opc.clase !== undefined) enLista('Clase', opc.clase, CLASES);
  if (opc.anio !== undefined) validarAnio(opc.anio);
  if (opc.region !== undefined) enLista('Región', opc.region, Object.keys(REGIONES));
}

/** Piel, cabello, peinado, barba, tocado y calzado. */
function validarAspecto(opc) {
  const dado = (k) => opc[k] !== undefined && opc[k] !== null;
  if (dado('piel')) hexOId('Piel', opc.piel, PIELES.map((p) => p.id));
  if (dado('cabello')) hexOId('Cabello', opc.cabello, CABELLOS.map((c) => c.id));
  if (dado('peinado')) enLista('Peinado', opc.peinado, PEINADOS_ID);
  if (opc.barba !== undefined && typeof opc.barba !== 'boolean') enLista('Barba', opc.barba, [...BARBAS_ID, true, false]);
  if (dado('tocado')) enLista('Tocado', opc.tocado, TOCADOS_ID);
  if (dado('calzado')) enLista('Calzado', opc.calzado, PRENDAS.filter((p) => p.ranura === 'calzado').map((p) => p.id));
}

/** Modo de color, variación, estilo, esquema y paleta. */
function validarColor(opc) {
  if (opc.colores !== undefined) enLista('Colores', opc.colores, ['atuendo', 'prenda']);
  if (opc.variacion !== undefined) numero('Variación', opc.variacion, 0, 1);
  if (opc.estilo !== undefined) enLista('Estilo', opc.estilo, ESTILOS_ROPA_NUEVA);
  if (opc.esquema !== undefined) enLista('Esquema', opc.esquema, ESQUEMAS);
  if (opc.paleta !== undefined) {
    if (opc.paleta === null || typeof opc.paleta !== 'object') throw new Error('La paleta debe ser un objeto {A, B, C, D} con colores #rrggbb.');
    for (const k of Object.keys(opc.paleta)) enLista('Letra de paleta', k, LETRAS_PALETA);
    for (const [k, v] of Object.entries(opc.paleta)) if (!esHex(v)) throw new Error(`Color de paleta no válido en ${k}: ${mostrar(v)}. Debe ser #rrggbb.`);
  }
}

/** `prendas`: lista de prendas ya armadas. */
function validarPrendas({ prendas }) {
  if (prendas === undefined || prendas === null) return;
  if (!Array.isArray(prendas)) throw new Error('`prendas` debe ser una lista de prendas ya armadas.');
  prendas.forEach(validarObjetoPrenda);
}

/** `vestir`: lista de ids o un objeto { ranura: id }. */
function validarVestir(opc) {
  if (opc.vestir !== undefined && opc.vestir !== null) {
    if (typeof opc.vestir !== 'object') throw new Error('`vestir` debe ser una lista de ids de prenda o un objeto { ranura: id }.');
  }
}

/** Todas las opciones de `generarPersona`, `generarPersonaConRopaNueva` y `generarSVG`. */
const OPCIONES = ['semilla', 'sexo', 'edad', 'corpulencia', 'altura', 'postura', 'saludo', 'pose', 'atuendo', 'region', 'anio', 'clase', 'etnia', 'piel', 'cabello', 'peinado', 'barba', 'tocado', 'calzado',
  'paleta', 'variacion', 'colores', 'vestir', 'prendas', 'estilo', 'esquema', 'ropaNueva', 'detalle', 'vista', 'contorno', 'rasgos', 'fondo', 'compacto'];

/** Comprueba las opciones de `generarPersona` (y de `generarRopaNueva`); no cambia nada, solo lanza si algo no vale. */
export function validarOpciones(opc = {}) {
  validarNombres(opc, OPCIONES);
  validarSemilla(opc.semilla);
  validarCuerpo(opc);
  validarEscena(opc);
  validarAspecto(opc);
  validarColor(opc);
  validarVestir(opc);
  validarPrendas(opc);
}
