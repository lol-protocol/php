// Las dos formas de vestir a una persona: con un atuendo del catálogo o con ropa inventada.

import { renderizar } from '../dibujo/renderizar.js';
import { crearAzar } from '../nucleo/azar.js';
import { enumerar } from '../nucleo/texto.js';
import { generarPersona } from './generador.js';
import { generarRopaNueva } from './ropa-nueva.js';
import { quienEs } from './rasgos-persona.js';
import { validarOpciones } from './validacion.js';

/** Con `ropaNueva` o `estilo` se viste ropa inventada. */
export const pideRopaNueva = (opc) => !!(opc?.ropaNueva || opc?.estilo);

/** La persona que piden las opciones, con ropa inventada o del catálogo. */
export const personaSegun = (opc) => (pideRopaNueva(opc) ? generarPersonaConRopaNueva(opc) : generarPersona(opc));

/** Una persona con ropa inventada en lugar de un atuendo del catálogo. */
export function generarPersonaConRopaNueva(opc = {}) {
  validarOpciones(opc);
  const semilla = opc.semilla ?? 1;
  const sexo = opc.sexo ?? (crearAzar(`persona:${semilla}`).bool() ? 'f' : 'm');
  const ropa = generarRopaNueva({ semilla, sexo, estilo: opc.estilo ?? 'sobrio', esquema: opc.esquema, paleta: opc.paleta });
  // Sin `vestir` ni `calzado`: no se usan y sus avisos (prendas superpuestas) hablarían de ropa que no se dibuja.
  const base = generarPersona({ ...opc, sexo, vestir: undefined, calzado: undefined, prendas: ropa.prendas, paleta: ropa.paleta });
  base.titulo = ropa.nombre;
  base.descripcion = `${quienEs(sexo, base.edad)} con ${ropa.nombre.toLowerCase()}.`;
  base.atuendo = null;
  const sinUso = ['vestir', 'calzado', 'prendas'].filter((k) => opc[k] !== undefined && opc[k] !== null);
  if (sinUso.length) base.avisos.push(`Con ropa nueva no se usa: ${enumerar(sinUso)}.`);
  return base;
}

export function generarSVG(opc = {}) {
  const persona = personaSegun(opc);
  return renderizar(persona, { detalle: opc.detalle, fondo: opc.fondo, contorno: opc.contorno, compacto: opc.compacto });
}
