/*
 * Análisis: cómo se agrupan las notas por pista y canal, y cuáles son candidatas a melodía.
 *
 * Navegador y Node. analisis.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const T = enNode ? require('./teoria.js') : raiz.Teoria;
  const { redondear, puntajeMelodia } = enNode ? require('./analisis-notas.js') : raiz.AnalisisNotas;
  const { CANAL_BATERIA } = enNode ? require('./utilidades.js') : raiz.Utilidades;

  const TODAS = 'todas'; // «todas las pistas juntas»: la línea superior del conjunto

  function claveGrupo(pista, canal) {
    return pista + ':' + canal;
  }

  // Límites del análisis: un MIDI dañado puede traer una nota de medio millón de pulsos (80 horas), y el
  // análisis de acordes recorre un tramo por cada pulso. Se mira hasta el pulso 20 000 (unas 3 horas a
  // 100 bpm) y una nota no pasa de 64 pulsos (16 compases: la melodía se cuantiza a 8 como mucho).
  const MAX_PULSOS = 20000;

  const MAX_DURACION = 64;

  function notasTonales(midi) {
    const out = [];
    for (const n of midi.notas) {
      if (n.canal === CANAL_BATERIA || !(n.inicioPulso < MAX_PULSOS)) continue;
      out.push(n.durPulsos > MAX_DURACION ? Object.assign({}, n, { durPulsos: MAX_DURACION }) : n);
    }
    return out;
  }

  /** Las notas tonales agrupadas por pista y canal: Map clave -> {clave, pista, canal, notas}. */
  function agrupar(tonales) {
    const grupos = new Map();
    for (const n of tonales) {
      const clave = claveGrupo(n.pista, n.canal);
      if (!grupos.has(clave)) grupos.set(clave, { clave: clave, pista: n.pista, canal: n.canal, notas: [] });
      grupos.get(clave).notas.push(n);
    }
    return grupos;
  }

  /**
   * Las pistas que pueden dar la melodía de un MIDI, de la más a la menos probable según el
   * puntaje automático: {clave, pista, canal, nombre, programa, notas, media, puntaje,
   * automatica}. La que elige el análisis automático lleva automatica: true. Si hay más de
   * un grupo se agrega al final «todas las pistas juntas» (clave `todas`), para una melodía
   * repartida entre varios instrumentos. Un grupo de menos de 6 notas tiene puntaje null.
   */
  function candidatas(midi) {
    const tonales = notasTonales(midi);
    const lista = [];
    agrupar(tonales).forEach(function (g) {
      const nombre = midi.pistas[g.pista] ? midi.pistas[g.pista].nombre : '';
      const p = puntajeMelodia(g, nombre);
      let suma = 0;
      for (const n of g.notas) suma += n.nota;
      lista.push({ clave: g.clave, pista: g.pista, canal: g.canal, nombre: nombre, programa: g.notas[0].programa, notas: g.notas.length, media: Math.round(suma / g.notas.length), puntaje: p === -Infinity ? null : redondear(p), automatica: false, todas: false });
    });
    lista.sort(function (a, b) {
      return (b.puntaje === null ? -Infinity : b.puntaje) - (a.puntaje === null ? -Infinity : a.puntaje) || a.pista - b.pista || a.canal - b.canal;
    });
    if (lista.length && lista[0].puntaje !== null) lista[0].automatica = true;
    if (lista.length >= 2) lista.push({ clave: TODAS, pista: -1, canal: -1, nombre: '', programa: 0, notas: tonales.length, media: 0, puntaje: null, automatica: false, todas: true });
    return lista;
  }

  /** Una línea para mostrar en la lista de canciones: «pista 2 «Melody» · canal 1 · 312 notas · do5». */
  function describir(c) {
    if (c.todas) return 'todas las pistas juntas (la línea superior del conjunto)';
    return 'pista ' + (c.pista + 1) + (c.nombre ? ' «' + c.nombre + '»' : '') + ' · canal ' + (c.canal + 1) + ' · ' + c.notas + ' notas · ' + T.nombreNota(c.media);
  }

  const API = {
    candidatas: candidatas,
    describir: describir,
    TODAS: TODAS,
    notasTonales: notasTonales,
    agrupar: agrupar,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.AnalisisPistas = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
