// Generador de personas: elige un atuendo del catálogo (o inventa uno), le pone colores y devuelve la
// descripción que `renderizar` dibuja. Con la misma semilla y las mismas opciones sale siempre lo mismo.

import { crearAzar } from '../nucleo/azar.js';
import { PIELES, CABELLOS } from '../../datos/catalogo/colores/pieles-cabellos.js';
import { TINTES, TINTES_POR_ID } from '../../datos/catalogo/colores/tintes.js';
import { PRENDAS } from '../../datos/catalogo/prendas/index.js';
import { ATUENDOS, REGIONES } from '../../datos/catalogo/atuendos/index.js';
import { ETNIAS } from '../../datos/catalogo/etnias/index.js';
import { distribucionColor, catalogoColores, muestrearColor, muestrearColorLibre } from '../../datos/catalogo/colores/distribucion.js';
import { perfilDe, PERFILES } from '../../datos/catalogo/colores/perfiles.js';
import { CORPULENCIAS, POSTURAS, POSE_FIRME, poseAleatoria, medidas } from '../figura/cuerpo/cuerpo.js';
import { renderizar } from '../dibujo/renderizar.js';
import { redondear } from '../nucleo/numeros.js';
import { enumerar, textoDeAnio, textoDeEpoca } from '../nucleo/texto.js';
import { validarOpciones } from './validacion.js';
import { elegirAtuendo } from './seleccion-atuendo.js';
import { armarVestuario } from './vestuario.js';
import { armarCabeza } from './cabeza-persona.js';
import { armarCuerpo } from './cuerpo-persona.js';
import { edadAleatoria, elegirCabello, elegirPiel, quienEs } from './rasgos-persona.js';
import { menorConfianza, normalizarEtnia } from './etnia-persona.js';
import { generarRopaNueva } from './ropa-nueva.js';
export { buscarAtuendos, edadesDe, listarCatalogo, listarRegiones } from './consulta-catalogo.js';
export { generarPaleta, tintesDelAnio } from './paleta.js';
export { generarRopaNueva } from './ropa-nueva.js';

/** Agrega a `estimaciones` lo que se dedujo de la etnia (piel, cabello, estatura, complexión y barba). */
function estimarPorEtnia({ opc, etnia, sexo, edad, anio, cuerpo, barbaId }, estimaciones) {
  if (!etnia) return;
  const nombres = enumerar(etnia.map((x) => x.e.nombre));
  if (!opc.piel) estimaciones.push(`Piel: ${etnia.length > 1 ? 'promedio' : 'rango habitual'} de ${nombres}, con variación individual.`);
  if (!opc.cabello) estimaciones.push(`Cabello: color habitual de ${nombres}${edad > 45 ? ', con canas según la edad' : ''}.`);
  if (opc.altura === undefined) estimaciones.push(`Estatura: unos ${Math.round(medidas(cuerpo).cm)} cm, estimada con ${enumerar([`el promedio de ${nombres}`, 'la edad', ...(anio !== undefined ? ['el año'] : [])])}.`);
  if (!opc.corpulencia) estimaciones.push(`Complexión: ${cuerpo.corpulencia}, elegida según lo habitual en ${nombres}.`);
  if (sexo === 'm' && edad >= 17 && opc.barba === undefined) estimaciones.push(`Barba: ${barbaId === 'ninguna' ? 'sin barba' : barbaId}, según la frecuencia en ${nombres}.`);
}

/**
 * Opciones (todas opcionales; una opción mal escrita lanza un Error, ver generador/validacion.js): semilla, sexo ('f'|'m'), edad (2 a 100),
 * corpulencia (nombre o número), altura (cm), postura, atuendo (id), region, anio, clase ('baja'|'media'|'alta'), etnia (id, lista,
 * texto con comas o { id: peso }), piel, cabello, barba (true|false|id), peinado, tocado, calzado, paleta ({A,B,C,D} en hex),
 * variacion (0..1), colores ('atuendo'|'prenda'), vestir (ids de prenda o { ranura: id }), saludo ('derecha'|'izquierda'|'ambas'|'ninguno'),
 * pose ('casual'|'firme'|'infantil'|'mayor'|'segun-edad' o un objeto parcial: brazoLibre, manos, carga, cabeza…), vista ('frente'|'espalda'),
 * detalle ('minimo'|'medio'|'alto'), contorno ('ninguno'|'suave'), rasgos (true: ojos, cejas y boca suaves), fondo,
 * prendas (lista propia de prendas ya armadas).
 */
export function generarPersona(opc = {}) {
  validarOpciones(opc);
  const semilla = opc.semilla ?? 1;
  const azar = crearAzar(`persona:${semilla}`);
  const sexo = opc.sexo ?? (azar.bool() ? 'f' : 'm');
  const edad = Math.round(opc.edad ?? edadAleatoria(azar));
  const anio = opc.anio;
  const etnia = normalizarEtnia(opc.etnia);

  const seleccion = elegirAtuendo(opc, azar, { sexo, edad, anio, etnia });
  const { atuendo } = seleccion;
  const vestuario = armarVestuario(opc, atuendo, azar, { anio, epoca: seleccion.epoca });
  const { prendas, vestirReal, pal, nombresPaleta } = vestuario;
  // Con prendas elegidas a mano o inventadas, el atuendo solo aporta peinados y tocados: no se describe como si lo llevara puesto.
  const aMedida = vestirReal || !!opc.prendas;
  const estimaciones = aMedida ? [] : [...seleccion.estimaciones], avisos = aMedida ? [...vestuario.avisos] : [...seleccion.avisos, ...vestuario.avisos];
  const piel = elegirPiel(azar.hijo('piel'), atuendo, opc, etnia);
  const colorPelo = elegirCabello(azar.hijo('cabello'), piel, edad, opc, etnia);
  const { estilo, barbaId, tocado, rostro } = armarCabeza(opc, atuendo, azar, { etnia, sexo, edad, pal });
  const cuerpo = armarCuerpo(opc, azar, { etnia, sexo, edad, anio });

  const deEtnias = (campo) => (etnia ?? []).map((x) => x.e[campo]);
  estimarPorEtnia({ opc, etnia, sexo, edad, anio, cuerpo, barbaId }, estimaciones);
  return {
    semilla, titulo: aMedida ? 'Vestuario a medida' : atuendo.nombre,
    descripcion: aMedida
      ? `${quienEs(sexo, edad)} con vestuario a medida (${prendas.map((p) => p.nombre ?? p.id ?? p.plantilla).join(', ')}).`
      : `${quienEs(sexo, edad)}; ${atuendo.nombre} (${REGIONES[atuendo.region]}, ${textoDeEpoca(atuendo.epoca)}).`,
    sexo, edad, atuendo: atuendo.id, region: atuendo.region, epoca: atuendo.epoca, clase: atuendo.clase, anioRopa: vestuario.anioRopa,
    cuerpo, rostro, piel,
    cabello: { estilo, color: colorPelo }, barba: { estilo: barbaId, color: colorPelo }, tocado,
    prendas, paleta: pal, nombresPaleta,
    coloresPrendas: prendas.filter((p) => p.colorInfo).map((p) => ({ prenda: p.id, nombre: p.nombre, roles: p.colorInfo })),
    etnia: etnia ? etnia.map((x) => ({ id: x.e.id, nombre: x.e.nombre, peso: redondear(x.peso, 2) })) : null,
    estimaciones, avisos,
    confianza: menorConfianza([atuendo.confianza, ...deEtnias('confianza')]),
    notas: [aMedida ? '' : atuendo.nota, ...deEtnias('nota')].filter(Boolean),
    fuentes: [...new Set([aMedida ? '' : atuendo.fuente, ...deEtnias('fuente')].filter(Boolean))],
    detalle: opc.detalle ?? 'medio', contorno: opc.contorno ?? 'ninguno', fondo: opc.fondo ?? 'ninguno',
    ...(opc.vista === 'espalda' ? { vista: 'espalda' } : {}),
  };
}

// ---------- Ropa nueva ----------

/** Una persona con ropa inventada en lugar de un atuendo del catálogo. */
export function generarPersonaConRopaNueva(opc = {}) {
  validarOpciones(opc);
  const semilla = opc.semilla ?? 1;
  const sexo = opc.sexo ?? (crearAzar(`persona:${semilla}`).bool() ? 'f' : 'm');
  const ropa = generarRopaNueva({ semilla, sexo, estilo: opc.estilo ?? 'sobrio', esquema: opc.esquema, paleta: opc.paleta });
  const base = generarPersona({ ...opc, sexo, prendas: ropa.prendas, paleta: ropa.paleta });
  base.titulo = ropa.nombre;
  base.descripcion = `${quienEs(sexo, base.edad)} con ${ropa.nombre.toLowerCase()}.`;
  base.atuendo = null;
  const sinUso = ['vestir', 'calzado', 'prendas'].filter((k) => opc[k] !== undefined && opc[k] !== null);
  if (sinUso.length) base.avisos.push(`Con ropa nueva no se usa: ${enumerar(sinUso)}.`);
  return base;
}

export function generarSVG(opc = {}) {
  const persona = opc.ropaNueva || opc.estilo ? generarPersonaConRopaNueva(opc) : generarPersona(opc);
  return renderizar(persona, { detalle: opc.detalle, fondo: opc.fondo, contorno: opc.contorno, compacto: opc.compacto });
}

export { textoDeAnio };
export { POSE_FIRME, poseAleatoria, muestrearColorLibre };
export { renderizar, PIELES, CABELLOS, TINTES, ATUENDOS, PRENDAS, REGIONES, CORPULENCIAS, POSTURAS, ETNIAS, TINTES_POR_ID };
export { distribucionColor, catalogoColores, muestrearColor, perfilDe, PERFILES };
export { PEINADOS, BARBAS, TOCADOS } from '../figura/cabeza/cabeza.js';
export { PATRONES_ID } from '../nucleo/patrones.js';
