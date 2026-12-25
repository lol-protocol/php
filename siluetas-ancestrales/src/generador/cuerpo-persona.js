// Cuerpo de la persona: pose, complexión, estatura y saludo, según la etnia, la edad, el sexo y el año.

import { POSTURAS, POSE_FIRME, SALUDOS_ESTILO, poseAleatoria } from '../figura/cuerpo/cuerpo.js';
import { etapaDeEdad } from '../nucleo/edades.js';
import { copiar } from '../nucleo/tablas.js';
import { ESTATURA_REF, ajusteEstaturaAnio, sumaPesos } from './etnia-persona.js';

/** Devuelve la descripción del cuerpo que `renderizar` dibuja. */
export function armarCuerpo(opc, azar, { etnia, sexo, edad, anio }) {
  let pose;
  if (opc.pose === 'firme') pose = copiar(POSE_FIRME);
  else {
    const etapa = opc.pose === 'segun-edad' ? etapaDeEdad(edad) : opc.pose;
    const perfilPose = etapa === 'infantil' || etapa === 'mayor' ? etapa : undefined;
    pose = poseAleatoria(azar.hijo('pose'), 1, perfilPose);
    if (opc.pose && typeof opc.pose === 'object') pose = { ...pose, ...opc.pose, saludo: { ...pose.saludo, ...(SALUDOS_ESTILO[opc.pose.saludoEstilo] ?? {}), ...(opc.pose.saludo ?? {}) } };
    if (opc.postura !== undefined && !(opc.pose && opc.pose.angulos)) {
      const base = typeof opc.postura === 'number' ? opc.postura : (POSTURAS[opc.postura] ?? POSTURAS.relajada);
      pose.angulos = { 1: base + pose.angulos[1] * 0.2 - 1, '-1': base + pose.angulos['-1'] * 0.2 - 1 };
    }
  }
  const az2 = azar.hijo('cuerpo');
  const corpulenciaEstimada = etnia ? az2.ponderado(sumaPesos(etnia, (e) => e.corpulencia)) : az2.elegir(['delgada', 'media', 'media', 'media', 'robusta']);
  let escalaAltura;
  if (etnia && opc.altura === undefined) {
    const media = etnia.reduce((t, x) => t + x.e.altura[sexo === 'f' ? 0 : 1] * x.peso, 0);
    escalaAltura = (media / ESTATURA_REF[sexo]) * (1 + ajusteEstaturaAnio(anio)) * az2.entre(0.97, 1.03);
  }
  return {
    sexo, edad, escalaAltura,
    corpulencia: opc.corpulencia ?? corpulenciaEstimada,
    altura: opc.altura, postura: opc.postura ?? 'firme', pose,
    saludo: opc.saludo === false || opc.saludo === 'ninguno' || opc.saludo === 'ninguna' ? null : (opc.saludo ?? 'derecha'),
  };
}
