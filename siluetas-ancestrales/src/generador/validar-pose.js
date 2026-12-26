// Validación de la postura, el saludo y la pose (la parte de las opciones con más reglas propias).

import { BRAZOS_LIBRES, MANOS, POSTURAS, SALUDOS_ESTILO } from '../figura/cuerpo/cuerpo.js';
import { mostrar } from '../nucleo/texto.js';
import { enLista, noValido } from './comprobaciones.js';

const SALUDOS = ['derecha', 'izquierda', 'ambas', 'ambos', 'ninguno', 'ninguna'];

// Las partes numéricas de una pose: sueltas y dentro de cada grupo (`angulos`, `codos` y `munecas` van por lado, 1 y -1).
const NUMEROS_DE_POSE = ['cabeza', 'inclinacion', 'abre', 'giro', 'hombros', 'columna', 'cinturaCodo', 'dedos'];
const GRUPOS_DE_POSE = { saludo: ['codo', 'antebrazo', 'mano'], angulos: ['1', '-1'], codos: ['1', '-1'], munecas: ['1', '-1'] };
const finito = (campo, valor) => {
  if (valor !== undefined && valor !== null && !Number.isFinite(valor)) throw new Error(`${campo} ${noValido(campo)}: ${mostrar(valor)}. Debe ser un número.`);
};
function validarNumerosDePose(pose) {
  for (const k of NUMEROS_DE_POSE) finito(`pose.${k}`, pose[k]);
  for (const [grupo, claves] of Object.entries(GRUPOS_DE_POSE)) for (const k of claves) finito(`pose.${grupo}.${k}`, pose[grupo]?.[k]);
}

/** La postura, el saludo y la pose de las opciones. */
export function validarPosturaYPose(opc) {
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
