// Validación de las opciones que recibe el generador. Un valor mal escrito (`sexo: 'z'`, `peinado: 'corot'`,
// `edad: 150`) lanza un Error que dice qué valores hay, en vez de caer en silencio en uno por defecto o
// fallar más adelante con un mensaje que no ayuda. Es la misma forma que ya usan `etnia` y `atuendo`.

import { PIELES, CABELLOS } from '../../datos/catalogo/colores/pieles-cabellos.js';
import { PRENDAS } from '../../datos/catalogo/prendas/index.js';
import { REGIONES } from '../../datos/catalogo/atuendos/index.js';
import { PEINADOS_ID, TOCADOS_ID } from '../figura/cabeza/cabeza.js';
import { BRAZOS_LIBRES, MANOS, CORPULENCIAS, POSTURAS, SALUDOS_ESTILO, EDAD_MIN, EDAD_MAX, ALTURA_MIN, ALTURA_MAX, CORPULENCIA_MIN, CORPULENCIA_MAX } from '../figura/cuerpo/cuerpo.js';
import { esHex } from '../nucleo/color.js';
import { sugerencia } from '../nucleo/texto.js';
import { BARBAS_ID } from '../figura/cabeza/barbas.js';

const lista = (v) => v.join(', ');
// El adjetivo concuerda con el campo: «Edad no válida», «Sexo no válido», «pose.manos no válidas», «Colores no válidos».
const FEMENINOS = new Set(['Edad', 'Altura', 'Corpulencia', 'Clase', 'Región', 'Piel', 'Pose', 'Postura', 'Variación', 'Vista', 'Barba', 'Letra de paleta', 'pose.carga']);
const PLURALES = { Colores: 'no válidos', 'pose.manos': 'no válidas' };
const noValido = (campo) => PLURALES[campo] ?? (FEMENINOS.has(campo) ? 'no válida' : 'no válido');
const falla = (campo, valor, validos) => { throw new Error(`${campo} ${noValido(campo)}: ${JSON.stringify(valor)}. Valores posibles: ${lista(validos)}.`); };
const enLista = (campo, valor, validos) => { if (!validos.includes(valor)) falla(campo, valor, validos); };
const numero = (campo, valor, min, max, unidad = '') => {
  if (typeof valor !== 'number' || !Number.isFinite(valor) || valor < min || valor > max) {
    throw new Error(`${campo} ${noValido(campo)}: ${JSON.stringify(valor)}. Debe ser un número entre ${min} y ${max}${unidad}.`);
  }
};
const hexOId = (campo, valor, ids) => { if (!esHex(valor) && !ids.includes(valor)) falla(campo, valor, [...ids, '#rrggbb']); };

const DETALLES = ['minimo', 'medio', 'alto'];
/** Comprueba el nivel de detalle; `campo` es el nombre con el que sale en el error. */
export const validarDetalle = (valor, campo = 'detalle') => enLista(campo, valor, DETALLES);

const ESTILOS_ROPA_NUEVA = ['sobrio', 'trabajo', 'festivo', 'ceremonial'];
const ESQUEMAS = ['analogo', 'complementario', 'triada', 'monocromo', 'tierra', 'festivo'];
const SALUDOS = ['derecha', 'izquierda', 'ambas', 'ambos', 'ninguno', 'ninguna'];

// Las partes numéricas de una pose: sueltas y dentro de cada grupo (`angulos`, `codos` y `munecas` van por lado, 1 y -1).
const NUMEROS_DE_POSE = ['cabeza', 'inclinacion', 'abre', 'giro', 'hombros', 'columna', 'cinturaCodo', 'dedos'];
const GRUPOS_DE_POSE = { saludo: ['codo', 'antebrazo', 'mano'], angulos: ['1', '-1'], codos: ['1', '-1'], munecas: ['1', '-1'] };
const finito = (campo, valor) => {
  if (valor !== undefined && valor !== null && !Number.isFinite(valor)) throw new Error(`${campo} ${noValido(campo)}: ${typeof valor === 'number' ? valor : JSON.stringify(valor)}. Debe ser un número.`);
};
function validarNumerosDePose(pose) {
  for (const k of NUMEROS_DE_POSE) finito(`pose.${k}`, pose[k]);
  for (const [grupo, claves] of Object.entries(GRUPOS_DE_POSE)) for (const k of claves) finito(`pose.${grupo}.${k}`, pose[grupo]?.[k]);
}

/** Sexo, edad, medidas, postura, saludo y pose. */
function validarCuerpo(opc) {
  if (opc.sexo !== undefined) enLista('Sexo', opc.sexo, ['f', 'm']);
  if (opc.edad !== undefined) numero('Edad', opc.edad, EDAD_MIN, EDAD_MAX, ' años');
  if (opc.altura !== undefined) numero('Altura', opc.altura, ALTURA_MIN, ALTURA_MAX, ' cm');
  if (opc.corpulencia !== undefined) {
    if (typeof opc.corpulencia === 'number') numero('Corpulencia', opc.corpulencia, CORPULENCIA_MIN, CORPULENCIA_MAX);
    else enLista('Corpulencia', opc.corpulencia, Object.keys(CORPULENCIAS));
  }
  if (typeof opc.postura === 'number') finito('Postura', opc.postura);
  else if (opc.postura !== undefined) enLista('Postura', opc.postura, Object.keys(POSTURAS));
  if (opc.saludo !== undefined && opc.saludo !== false && opc.saludo !== null) enLista('Saludo', opc.saludo, SALUDOS);
  if (opc.pose !== undefined && opc.pose !== null && typeof opc.pose !== 'object') enLista('Pose', opc.pose, ['casual', 'firme', 'infantil', 'mayor', 'segun-edad']);
  if (opc.pose && typeof opc.pose === 'object') {
    if (opc.pose.brazoLibre !== undefined) enLista('pose.brazoLibre', opc.pose.brazoLibre, BRAZOS_LIBRES);
    if (opc.pose.saludoEstilo !== undefined) enLista('pose.saludoEstilo', opc.pose.saludoEstilo, Object.keys(SALUDOS_ESTILO));
    if (opc.pose.manos !== undefined) enLista('pose.manos', opc.pose.manos, MANOS);
    if (opc.pose.carga !== undefined) enLista('pose.carga', opc.pose.carga, [-1, 0, 1]);
    validarNumerosDePose(opc.pose);
  }
}

/** Detalle, vista y contorno: lo que también se le puede pedir a `renderizar`. */
export function validarDibujo({ detalle, vista, contorno }) {
  if (detalle !== undefined) validarDetalle(detalle, 'Detalle');
  if (vista !== undefined) enLista('Vista', vista, ['frente', 'espalda']);
  if (contorno !== undefined) enLista('Contorno', contorno, ['ninguno', 'suave']);
}

/** Lo que se pide del dibujo, la clase, el año y la región. */
function validarEscena(opc) {
  validarDibujo(opc);
  if (opc.clase !== undefined) enLista('Clase', opc.clase, ['baja', 'media', 'alta']);
  if (opc.anio !== undefined) numero('Año', opc.anio, -100000, 3000);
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
    for (const k of Object.keys(opc.paleta)) enLista('Letra de paleta', k, ['A', 'B', 'C', 'D']);
    for (const [k, v] of Object.entries(opc.paleta)) if (!esHex(v)) throw new Error(`Color de paleta no válido en ${k}: ${JSON.stringify(v)}. Debe ser #rrggbb.`);
  }
}

/** `vestir`: lista de ids o un objeto { ranura: id }. */
function validarVestir(opc) {
  if (opc.vestir !== undefined && opc.vestir !== null) {
    const v = Array.isArray(opc.vestir) ? opc.vestir : (typeof opc.vestir === 'object' ? Object.values(opc.vestir) : null);
    if (!v) throw new Error('`vestir` debe ser una lista de ids de prenda o un objeto { ranura: id }.');
  }
}

/** Todas las opciones de `generarPersona`, `generarPersonaConRopaNueva` y `generarSVG`. */
const OPCIONES = ['semilla', 'sexo', 'edad', 'corpulencia', 'altura', 'postura', 'saludo', 'pose', 'atuendo', 'region', 'anio', 'clase', 'etnia', 'piel', 'cabello', 'peinado', 'barba', 'tocado', 'calzado',
  'paleta', 'variacion', 'colores', 'vestir', 'prendas', 'estilo', 'esquema', 'ropaNueva', 'detalle', 'vista', 'contorno', 'rasgos', 'fondo', 'compacto'];

/** Un nombre de opción mal escrito (`sexoo`) no se ignora. */
export function validarNombres(opc, opciones = OPCIONES) {
  for (const k of Object.keys(opc)) if (!opciones.includes(k)) throw new Error(`Opción desconocida: «${k}»${sugerencia(k, opciones)}. Opciones: ${lista(opciones)}.`);
}

/** Comprueba las opciones de `generarPersona` (y de `generarRopaNueva`); no cambia nada, solo lanza si algo no vale. */
export function validarOpciones(opc = {}) {
  if (opc === null || typeof opc !== 'object') throw new Error('Las opciones deben ser un objeto.');
  validarNombres(opc);
  validarCuerpo(opc);
  validarEscena(opc);
  validarAspecto(opc);
  validarColor(opc);
  validarVestir(opc);
}
