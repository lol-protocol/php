// Cuerpo de frente: proporciones según edad, sexo y corpulencia, y las piezas de piel.
// Todo se mide en píxeles del lienzo (600 × 1000), con el eje en x = 300 y los pies en y = 980.

import { mostrar } from '../../nucleo/texto.js';
import { interpolar, lerp, limitar } from '../../nucleo/numeros.js';
import { ALTURA, ALTURA_MAX, ALTURA_MIN, CABEZAS, CORPULENCIAS, EDAD_MAX, EDAD_MIN, LIENZO, NIVELES, POSTURAS } from './medidas-base.js';
import { normalizarPose } from './pose.js';
import { anchosDelCuerpo } from './anchos.js';
import { armarBrazos } from './brazos.js';
import { armarPiernas } from './piernas.js';
export { ALTURA_MAX, ALTURA_MIN, CORPULENCIAS, CORPULENCIA_MAX, CORPULENCIA_MIN, EDAD_MAX, EDAD_MIN, LIENZO, POSTURAS } from './medidas-base.js';
export { POSE_FIRME, SALUDOS_ESTILO, normalizarPose, poseAleatoria } from './pose.js';
export { BRAZOS_LIBRES, MANOS } from './brazos.js';
export { brazoEnU, brazoLado, deformar, lineaEnY, perfilTorso, piernaLado, trazoBrazo, trazoCuello, trazoPie, trazoPierna, trazoTorso } from './miembros.js';
export { trazoAntebrazo, trazoMano } from './manos.js';

/**
 * Calcula todas las medidas del cuerpo.
 * opc: { sexo: 'f'|'m', edad (años), corpulencia (nombre o número), altura (cm, opcional), postura, vista ('espalda': los brazos como se ven por detrás) }
 */
export function medidas(opc = {}) {
  if (opc.sexo !== undefined && opc.sexo !== 'f' && opc.sexo !== 'm') throw new Error(`Sexo no válido: ${mostrar(opc.sexo)}. Valores posibles: 'f' o 'm'.`);
  const sexo = opc.sexo === 'f' ? 'f' : 'm';
  const edad = limitar(Number(opc.edad ?? 30), EDAD_MIN, EDAD_MAX);
  const corp = typeof opc.corpulencia === 'number' ? opc.corpulencia : (CORPULENCIAS[opc.corpulencia] ?? 1);
  const escalaAltura = limitar(Number(opc.escalaAltura ?? 1), 0.8, 1.2);
  const cm = limitar(Number(opc.altura ?? interpolar(ALTURA[sexo], Math.min(edad, 20)) * escalaAltura * (edad > 60 ? 1 - (edad - 60) * 0.0009 : 1)), ALTURA_MIN, ALTURA_MAX);
  const H = cm * 4.9;
  const cabezas = interpolar(CABEZAS, Math.min(edad, 18));
  // u = 0 niño pequeño, 1 adulto (según proporción de la cabeza)
  const u = limitar((cabezas - 4.5) / 3, 0, 1);
  const { cx, suelo } = LIENZO;
  const top = suelo - H;
  const y = {};
  for (const [k, [nino, adulto]] of Object.entries(NIVELES)) y[k] = top + H * lerp(nino, adulto, u);
  y.menton = top + H / cabezas;
  y.cabeza = top;
  y.suela = suelo;
  y.cuello = y.menton + (y.hombro - y.menton) * 0.12;

  const w = anchosDelCuerpo({ H, u, sexo, corp, edad });

  const grados0 = typeof opc.postura === 'number' ? opc.postura : (POSTURAS[opc.postura] ?? POSTURAS.firme);
  const pose = normalizarPose(opc.pose);

  // Saludo: `saludo` 'derecha' levanta la mano derecha de la persona, que de frente queda a la izquierda de quien mira.
  // 'ambas' levanta las dos manos (un saludo con los dos brazos).
  const ambas = opc.saludo === 'ambas' || opc.saludo === 'ambos';
  const saludoLado = opc.saludo === 'derecha' ? -1 : opc.saludo === 'izquierda' ? 1 : 0;
  const saludoLados = ambas ? [-1, 1] : saludoLado ? [saludoLado] : [];
  const brazos = armarBrazos({ w, y, H, pose, grados0, saludoLado, saludoLados, deEspalda: opc.vista === 'espalda' });
  const piernas = armarPiernas({ w, y, H, suelo, pose });

  return { sexo, edad, corpulencia: corp, cm, H, cx, top, suelo, y, w, grados: grados0, pose, brazos, saludoLado, saludoLados, piernas, cabezas, u, hombroX: w.hombro };
}


