// Generador de personas: elige un atuendo del catálogo (o inventa uno), le pone colores y devuelve la
// descripción que `renderizar` dibuja. Con la misma semilla y las mismas opciones sale siempre lo mismo.

import { hexARgb, crearAzar, variar, mezclar, oscurecer, aclarar, luminancia, hexAHsl, hslAHex, limitar, esHex } from './util.js';
import { PIELES, CABELLOS, TINTES, TINTES_POR_ID } from './datos/colores.js';
import { PRENDAS_POR_ID, PRENDAS } from './datos/prendas.js';
import { ATUENDOS, ATUENDOS_POR_ID, REGIONES } from './datos/atuendos.js';
import { MANDIBULAS_ID, PEINADOS, BARBAS, TOCADOS } from './cabeza.js';
import { PATRONES_ID } from './patrones.js';
import { CORPULENCIAS, POSTURAS, POSE_FIRME, SALUDOS_ESTILO, poseAleatoria } from './cuerpo.js';
import { renderizar } from './svg.js';
import { ETNIAS, ETNIAS_POR_ID } from './datos/etnias.js';
import { distribucionColor, catalogoColores, muestrearColor, muestrearColorLibre, perfilDe, PERFILES } from './datos/colores-prendas.js';
import { medidas } from './cuerpo.js';
import { validarOpciones } from './validacion.js';
import { TIPOS } from './tipos-de-ropa.js';
import { buscarAtuendos } from './generador-catalogo.js';
export { buscarAtuendos, edadesDe, listarCatalogo, listarRegiones } from './generador-catalogo.js';
import { coloresDePrenda, distinguirCapas, enlazarConjuntos, paletaDeAtuendo, variarParams } from './generador-color.js';
export { generarPaleta, tintesDelAnio } from './generador-color.js';
import { ESTATURA_REF, PREFIJOS_AJENOS, SEXOS, ajusteEstaturaAnio, edadAleatoria, elegirCabello, elegirPiel, menorConfianza, normalizarEtnia, sumaPesos } from './generador-persona.js';
import { generarRopaNueva } from './generador-ropa.js';
export { generarRopaNueva } from './generador-ropa.js';

// ---------- Consulta del catálogo ----------

/**
 * Opciones (todas opcionales; una opción mal escrita lanza un Error, ver validacion.js): semilla, sexo ('f'|'m'), edad (2 a 100),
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
  const estimaciones = [], avisos = [];

  // Atuendo: se afloja un filtro a la vez si no hay coincidencias, y se avisa de cuáles.
  let atuendo;
  if (opc.atuendo) {
    atuendo = ATUENDOS_POR_ID[opc.atuendo];
    if (!atuendo) throw new Error(`Atuendo desconocido: ${opc.atuendo}`);
  } else {
    const regiones = opc.region ? [opc.region] : (etnia ? etnia[0].e.regiones : null);
    const prefijos = opc.region ? null : (etnia ? etnia[0].e.prefijos : null);
    // Una etnia sin trajes con su nombre usa los de su región, pero no los que otro pueblo ya reclamó con su prefijo
    // (un inuit no se viste de sami, ni un mestizo latinoamericano de criollo de las islas).
    const excluirPrefijos = !opc.region && etnia && !prefijos ? PREFIJOS_AJENOS(etnia[0].e.id) : null;
    const f = (extra) => ({ regiones, prefijos, excluirPrefijos, anio, sexo, clase: opc.clase, edad, ...extra });
    const intentos = [
      [f({}), null],
      [f({ clase: undefined }), 'la clase social'],
      [f({ anio: undefined }), 'el año'],
      [f({ clase: undefined, anio: undefined }), 'el año y la clase social'],
      [f({ prefijos: null, excluirPrefijos: null, clase: undefined, anio: undefined }), 'el año, la clase social ni el pueblo concreto: es un atuendo de otro pueblo de la misma región'],
      [{ anio, sexo, clase: opc.clase, edad }, 'la región'],
      [{ anio, sexo, edad }, 'la región y la clase social'],
      [{ sexo, edad }, 'la región, el año y la clase social'],
      [{ sexo }, 'la edad, la región, el año ni la clase social: no hay atuendo para esa edad'],
    ].filter(([filtro], i, todos) => i === 0 || JSON.stringify(filtro) !== JSON.stringify(todos[i - 1][0]));
    for (const [filtro, relajado] of intentos) {
      let r = buscarAtuendos(filtro);
      if (r.length) {
        // Si se aflojó el año, se prefieren los atuendos de la época más cercana (un maya del 1000 se viste como el
        // noble que termina en 900 y no como el campesino que empieza en 1700).
        if (relajado && anio !== undefined && filtro.anio === undefined) {
          const lejania = (a) => (anio < a.epoca[0] ? a.epoca[0] - anio : anio > a.epoca[1] ? anio - a.epoca[1] : 0);
          const cerca = Math.min(...r.map(lejania));
          r = r.filter((a) => lejania(a) === cerca);
        }
        atuendo = azar.elegir(r);
        if (relajado) avisos.push(`No hay atuendo que cumpla ${relajado}${etnia ? ` para ${etnia[0].e.nombre}` : ''}: se eligió «${atuendo.nombre}» (${atuendo.epoca[0]} a ${atuendo.epoca[1]}).`);
        break;
      }
    }
    if (etnia && !opc.region) estimaciones.push(`Atuendo: «${atuendo.nombre}» (${REGIONES[atuendo.region]}), elegido por ser ${etnia.map((x) => x.e.nombre).join(' y ')}.`);
  }
  const anioPaleta = anio ?? Math.round((atuendo.epoca[0] + atuendo.epoca[1]) / 2);

  // Colores
  const paletaAtuendo = paletaDeAtuendo(atuendo, azar.hijo('paleta'), anioPaleta);
  const pal = opc.paleta ?? paletaAtuendo.colores;
  const nombresPaleta = opc.paleta ? null : paletaAtuendo.nombres;
  const paletaIds = paletaAtuendo.ids;
  if (!opc.paleta) avisos.push(...paletaAtuendo.avisos);
  const piel = elegirPiel(azar.hijo('piel'), atuendo, opc, etnia);
  const colorPelo = elegirCabello(azar.hijo('cabello'), piel, edad, opc, etnia);

  // Prendas
  const az = azar.hijo('prendas');
  const variacion = opc.variacion ?? 0.5;
  // `vestir`: prendas elegidas una por una (lista de ids o { ranura: id }); los colores salen del catálogo de cada prenda.
  let ids = atuendo.prendas.slice();
  const vestir = opc.vestir ? (Array.isArray(opc.vestir) ? opc.vestir : Object.values(opc.vestir)).filter(Boolean) : null;
  if (vestir && !vestir.length) avisos.push('Sin prendas elegidas: se usó el atuendo.');
  if (vestir && vestir.length) {
    ids = vestir.slice();
    for (const id of ids) if (!PRENDAS_POR_ID[id]) throw new Error(`Prenda desconocida: ${id}`);
    const porRanura = {};
    for (const id of ids) { const r = PRENDAS_POR_ID[id].ranura; (porRanura[r] ||= []).push(id); }
    for (const [r, l] of Object.entries(porRanura)) if (l.length > 1 && !['accesorio', 'cuello'].includes(r)) avisos.push(`Hay ${l.length} prendas en la ranura «${r}» (${l.join(', ')}): se dibujan superpuestas.`);
  }
  if (opc.calzado) ids = ids.filter((id) => PRENDAS_POR_ID[id].ranura !== 'calzado').concat(opc.calzado);
  const vestirReal = !!vestir && vestir.length > 0;
  const usarPerfiles = !opc.paleta && opc.colores !== 'atuendo';
  const idsPaleta = opc.paleta ? {} : paletaIds;
  const preferidos = Object.values(atuendo.paleta).flat();
  const ctxColor = { azar: az.hijo('colores'), anio: opc.anio ?? anioPaleta, usarPerfiles, idsPaleta, preferidos, libre: vestirReal && !opc.paleta && opc.colores !== 'atuendo' };
  const prendas = opc.prendas ?? ids.map((id) => {
    const pr = PRENDAS_POR_ID[id];
    if (!pr) throw new Error(`Prenda desconocida en ${atuendo.id}: ${id}`);
    const { k, info } = coloresDePrenda(pr, pal, ctxColor);
    return { id, nombre: pr.nombre, ranura: pr.ranura, plantilla: pr.plantilla, params: variarParams(pr.params, az, variacion), colores: k, colorInfo: info };
  });
  if (!opc.prendas) { enlazarConjuntos(prendas, az.hijo('conjuntos')); if (!vestirReal) distinguirCapas(prendas, pal); }

  // Cabeza
  const ah = azar.hijo('cabeza');
  const peinadosEtnia = etnia ? atuendo.peinados.filter((p) => etnia[0].e.peinados.includes(p)) : [];
  const peinadoId = opc.peinado ?? ah.elegir(peinadosEtnia.length ? peinadosEtnia : atuendo.peinados);
  let estilo = PEINADOS[peinadoId] ? peinadoId : 'corto'; // un peinado del atuendo que no exista se cambia por 'corto'; el pedido a mano ya se validó
  // Los mayores a veces pierden el pelo; la tonsura y las pelucas no se tocan.
  if (!opc.peinado && edad > 55 && sexo === 'm' && !['tonsura', 'peluca-barroca', 'peluca-egipcia'].includes(estilo) && ah.bool(0.25)) estilo = 'calvo';
  const quiereBarba = opc.barba === undefined ? true : opc.barba;
  let barbaId = 'ninguna';
  if (sexo === 'm' && edad >= 17 && quiereBarba) {
    if (typeof opc.barba === 'string') barbaId = opc.barba;
    else if (etnia) {
      const prob = etnia.reduce((t, x) => t + x.e.barba * x.peso, 0);
      const con = atuendo.barbas.filter((b) => b !== 'ninguna');
      barbaId = con.length && ah.bool(prob) ? ah.elegir(con) : 'ninguna';
    } else barbaId = ah.elegir(atuendo.barbas);
    if (typeof opc.barba !== 'string' && edad < 22 && ah.bool(0.6)) barbaId = 'ninguna';
  }
  const tocadoId = opc.tocado ?? ah.elegir(atuendo.tocados);
  const tocado = tocadoId && tocadoId !== 'ninguno' && TOCADOS[tocadoId]
    ? { id: tocadoId, colores: { principal: pal.A ?? '#c9b99a', secundario: pal.C ?? pal.B ?? '#8a6a3a', detalle: pal.D ?? '#caa24a' } }
    : null;
  if (tocado && (tocado.id === 'diadema' || tocado.id === 'corona' || tocado.id === 'trarilonko')) {
    tocado.colores.principal = pal.D ?? tocado.colores.principal;
    tocado.colores.secundario = pal.B ?? tocado.colores.secundario;
  }
  if (tocado && ['trarilonko'].includes(tocado.id)) tocado.colores.principal = '#b9bec6';

  const rostro = { ancho: 0.96 + ah.n() * 0.12, mandibula: ah.elegir(MANDIBULAS_ID), rasgos: !!opc.rasgos };
  // Pose: casual y distinta con cada semilla, salvo que se pida 'firme' (simétrica) o una pose a medida.
  let pose;
  if (opc.pose === 'firme') pose = POSE_FIRME;
  else {
    const perfilPose = opc.pose === 'segun-edad' ? (edad <= 12 ? 'infantil' : edad >= 65 ? 'mayor' : undefined) : (opc.pose === 'infantil' || opc.pose === 'mayor' ? opc.pose : undefined);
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
  const cuerpo = {
    sexo, edad, escalaAltura,
    corpulencia: opc.corpulencia ?? corpulenciaEstimada,
    altura: opc.altura, postura: opc.postura ?? 'firme', pose,
    saludo: opc.saludo === false || opc.saludo === 'ninguno' || opc.saludo === 'ninguna' ? null : (opc.saludo ?? 'derecha'),
  };

  if (etnia) {
    const nombres = etnia.map((x) => x.e.nombre).join(' y ');
    if (!opc.piel) estimaciones.push(`Piel: ${etnia.length > 1 ? `promedio de ${nombres}` : `rango habitual de ${nombres}`}, con variación individual.`);
    if (!opc.cabello) estimaciones.push(`Cabello: color habitual de ${nombres}${edad > 45 ? ', con canas según la edad' : ''}.`);
    if (opc.altura === undefined) estimaciones.push(`Estatura: unos ${Math.round(medidas(cuerpo).cm)} cm, estimada con el promedio de ${nombres}, la edad${anio !== undefined ? ' y el año' : ''}.`);
    if (!opc.corpulencia) estimaciones.push(`Complexión: ${cuerpo.corpulencia}, la más frecuente en ${nombres}.`);
    if (sexo === 'm' && edad >= 17 && opc.barba === undefined) estimaciones.push(`Barba: ${barbaId === 'ninguna' ? 'sin barba' : barbaId}, según la frecuencia en ${nombres}.`);
  }
  const decada = (n) => (n < 0 ? `${-n} a. C.` : `${n}`);
  return {
    semilla, titulo: vestirReal ? 'Vestuario a medida' : `${atuendo.nombre}`,
    descripcion: vestirReal ? `${SEXOS[sexo][0].toUpperCase() + SEXOS[sexo].slice(1)} de ${edad} años con vestuario a medida (${ids.map((i) => PRENDAS_POR_ID[i].nombre).join(', ')}).` : `${SEXOS[sexo][0].toUpperCase() + SEXOS[sexo].slice(1)} de ${edad} años; ${atuendo.nombre} (${REGIONES[atuendo.region]}, ${decada(atuendo.epoca[0])} a ${decada(atuendo.epoca[1])}).`,
    sexo, edad, atuendo: atuendo.id, region: atuendo.region, epoca: atuendo.epoca, clase: atuendo.clase,
    cuerpo, rostro, piel,
    cabello: { estilo, color: colorPelo }, barba: { estilo: barbaId, color: colorPelo }, tocado,
    prendas, paleta: pal, nombresPaleta,
    coloresPrendas: prendas.filter((p) => p.colorInfo).map((p) => ({ prenda: p.id, nombre: p.nombre, roles: p.colorInfo })),
    etnia: etnia ? etnia.map((x) => ({ id: x.e.id, nombre: x.e.nombre, peso: Math.round(x.peso * 100) / 100 })) : null,
    estimaciones, avisos,
    confianza: menorConfianza([atuendo.confianza, ...(etnia ? etnia.map((x) => x.e.confianza) : [])]),
    notas: [atuendo.nota, ...(etnia ? etnia.map((x) => x.e.nota) : [])].filter(Boolean),
    fuentes: [...new Set([atuendo.fuente, ...(etnia ? etnia.map((x) => x.e.fuente) : [])].filter(Boolean))],
    detalle: opc.detalle ?? 'medio', contorno: opc.contorno ?? 'ninguno', fondo: opc.fondo ?? 'ninguno',
    ...(opc.vista === 'espalda' ? { vista: 'espalda' } : {}),
  };
}

// ---------- Ropa nueva ----------

/** Una persona con ropa inventada en lugar de un atuendo del catálogo. */
export function generarPersonaConRopaNueva(opc = {}) {
  const semilla = opc.semilla ?? 1;
  validarOpciones(opc);
  const sexo = opc.sexo ?? (crearAzar(`persona:${semilla}`).bool() ? 'f' : 'm');
  const ropa = generarRopaNueva({ semilla, sexo, estilo: opc.estilo ?? 'sobrio', esquema: opc.esquema, paleta: opc.paleta });
  const base = generarPersona({ ...opc, sexo, prendas: ropa.prendas, paleta: ropa.paleta });
  base.titulo = ropa.nombre;
  base.descripcion = `${SEXOS[sexo][0].toUpperCase() + SEXOS[sexo].slice(1)} de ${base.edad} años con ${ropa.nombre.toLowerCase()}.`;
  base.atuendo = null;
  return base;
}

export function generarSVG(opc = {}) {
  const persona = opc.ropaNueva || opc.estilo ? generarPersonaConRopaNueva(opc) : generarPersona(opc);
  return renderizar(persona, { detalle: opc.detalle, fondo: opc.fondo, contorno: opc.contorno, compacto: opc.compacto });
}


export { POSE_FIRME, poseAleatoria, muestrearColorLibre };
export { renderizar, PIELES, CABELLOS, TINTES, ATUENDOS, PRENDAS, REGIONES, CORPULENCIAS, POSTURAS, ETNIAS, TINTES_POR_ID };
export { distribucionColor, catalogoColores, muestrearColor, perfilDe, PERFILES };
export { PEINADOS, BARBAS, TOCADOS } from './cabeza.js';
export { PATRONES_ID } from './patrones.js';
