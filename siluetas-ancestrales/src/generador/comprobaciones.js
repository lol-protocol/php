// Comprobaciones sueltas (un valor de una lista, un número en un rango, un color) con el mismo formato de error.

import { esHex } from '../nucleo/color.js';
import { sugerencia, mostrar } from '../nucleo/texto.js';

export const lista = (v) => v.join(', ');
// El adjetivo concuerda con el campo: «Edad no válida», «Sexo no válido», «pose.manos no válidas», «Colores no válidos».
const FEMENINOS = new Set(['Edad', 'Altura', 'Corpulencia', 'Clase', 'Región', 'Piel', 'Pose', 'Postura', 'Variación', 'Vista', 'Barba', 'Letra de paleta', 'pose.carga']);
const PLURALES = { Colores: 'no válidos', 'pose.manos': 'no válidas' };
export const noValido = (campo) => PLURALES[campo] ?? (FEMENINOS.has(campo) ? 'no válida' : 'no válido');
export const falla = (campo, valor, validos) => { throw new Error(`${campo} ${noValido(campo)}: ${mostrar(valor)}. Valores posibles: ${lista(validos)}.`); };
export const enLista = (campo, valor, validos) => { if (!validos.includes(valor)) falla(campo, valor, validos); };
export const numero = (campo, valor, min, max, unidad = '') => {
  if (typeof valor !== 'number' || !Number.isFinite(valor) || valor < min || valor > max) {
    throw new Error(`${campo} ${noValido(campo)}: ${mostrar(valor)}. Debe ser un número entre ${min} y ${max}${unidad}.`);
  }
};
export const hexOId = (campo, valor, ids) => { if (!esHex(valor) && !ids.includes(valor)) falla(campo, valor, [...ids, '#rrggbb']); };

export function validarObjeto(opc) {
  if (opc === null || typeof opc !== 'object') throw new Error('Las opciones deben ser un objeto.');
}

/** Un nombre de opción mal escrito (`sexoo`) no se ignora, y `null` o un texto en lugar de las opciones tampoco. */
export function validarNombres(opc, opciones) {
  validarObjeto(opc);
  for (const k of Object.keys(opc)) if (!opciones.includes(k)) throw new Error(`Opción desconocida: «${k}»${sugerencia(k, opciones)}. Opciones: ${lista(opciones)}.`);
}

/** Cada prenda de una lista (`persona.prendas` o la opción `prendas`) tiene que ser un objeto. */
export function validarObjetoPrenda(prenda, i) {
  if (prenda === null || typeof prenda !== 'object') throw new Error(`La prenda ${i + 1} debe ser un objeto { plantilla, params, colores }.`);
}
