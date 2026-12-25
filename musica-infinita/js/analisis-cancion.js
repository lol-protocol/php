/*
 * Análisis: el análisis de una canción: tonalidad, melodía en grados, frases y acordes.
 *
 * Navegador y Node. analisis.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const T = enNode ? require('./teoria.js') : raiz.Teoria;
  const { cuantizarDuracion, cuantizarInicio, redondear, puntajeMelodia, lineaSuperior } = enNode ? require('./analisis-notas.js') : raiz.AnalisisNotas;
  const { TODAS, notasTonales, agrupar } = enNode ? require('./analisis-pistas.js') : raiz.AnalisisPistas;
  const { bajoEn, segmentarFrases, extraerAcordes } = enNode ? require('./analisis-frases.js') : raiz.AnalisisFrases;

  /**
   * Analiza una canción ya leída con MidiArchivo.leer(). Devuelve null si no hay melodía.
   * opciones.melodia es la clave de la pista que la persona eligió (una de `candidatas`, o
   * `todas`): si no existe o no da una melodía de al menos 4 notas, se usa la automática y el
   * resultado lleva melodiaPedidaInvalida: true.
   */
  function analizar(midi, nombre, opciones) {
    if (!midi || !Array.isArray(midi.notas)) throw new TypeError('analizar necesita un MIDI ya leído con MidiArchivo.leer');
    const pedida = opciones && opciones.melodia ? String(opciones.melodia) : null;
    if (pedida) {
      const a = analizarCon(midi, nombre, pedida);
      if (a) return a;
      const auto = analizarCon(midi, nombre, null);
      if (auto) auto.melodiaPedidaInvalida = true;
      return auto;
    }
    return analizarCon(midi, nombre, null);
  }

  /**
   * La melodía que se analiza: la que pidió la persona o, si no pidió ninguna, el grupo (pista y canal) más
   * melódico. Devuelve {elegido, automatica}, o null si la pista pedida no existe o no tiene melodía
   * (analizar() cae entonces a la automática).
   */
  function elegirMelodia(midi, tonales, pedida) {
    const grupos = agrupar(tonales);
    if (pedida === TODAS) return { elegido: { clave: TODAS, notas: tonales }, automatica: false };
    if (pedida && grupos.has(pedida) && grupos.get(pedida).notas.length >= 4) return { elegido: grupos.get(pedida), automatica: false };
    if (pedida) return null;
    let elegido = null;
    let mejor = -Infinity;
    grupos.forEach(function (g) {
      const nombrePista = midi.pistas[g.pista] ? midi.pistas[g.pista].nombre : '';
      const p = puntajeMelodia(g, nombrePista);
      if (p > mejor) {
        mejor = p;
        elegido = g;
      }
    });
    return { elegido: elegido || { clave: TODAS, notas: tonales }, automatica: true };
  }

  /** La melodía en grados de la tonalidad, con inicios y duraciones cuantizados y sin inicios repetidos. */
  function melodiaCuantizada(notas, ton) {
    const linea = lineaSuperior(notas);
    const melodia = [];
    for (let i = 0; i < linea.length; i++) {
      const n = linea[i];
      const ini = cuantizarInicio(n.inicioPulso);
      const g = T.gradoDe(n.nota, ton.tonica, ton.modo);
      melodia.push({ g: g.grado, alt: g.alt, inicio: ini, durReal: n.durPulsos, vel: n.vel });
    }
    // Quita duplicados de inicio que dejó la cuantización.
    for (let i = melodia.length - 1; i > 0; i--) {
      if (melodia[i].inicio <= melodia[i - 1].inicio) melodia.splice(i, 1);
    }
    if (melodia.length < 4) return null;
    for (let i = 0; i < melodia.length; i++) {
      const m = melodia[i];
      const sig = melodia[i + 1];
      const ioi = sig ? sig.inicio - m.inicio : cuantizarDuracion(m.durReal);
      m.ioi = ioi > 8 ? 8 : cuantizarDuracion(ioi);
      m.dur = Math.min(m.ioi, cuantizarDuracion(Math.max(0.2, m.durReal)));
      m.inicio = redondear(m.inicio);
      delete m.durReal;
    }
    return melodia;
  }

  /** Los pulsos de un compás; si llega un análisis con un compás absurdo, 4. */
  function pulsosDelCompas(compas) {
    const pulsos = (compas.num * 4) / compas.den;
    return pulsos >= 0.5 && pulsos <= 16 ? pulsos : 4;
  }

  function analizarCon(midi, nombre, pedida) {
    const tonales = notasTonales(midi);
    if (tonales.length < 6) return null;

    const ton = T.detectarTonalidad(tonales.map(function (n) {
      return { nota: n.nota, dur: n.durPulsos };
    }), { final: bajoEn(tonales, 'ultimo'), inicial: bajoEn(tonales, 'primero') });
    const compas = midi.compases[0] || { num: 4, den: 4 };
    const pulsosCompas = pulsosDelCompas(compas);
    const bpm = Math.round(60e6 / midi.tempos[0].uspq);

    const eleccion = elegirMelodia(midi, tonales, pedida);
    if (!eleccion) return null;
    const { elegido, automatica } = eleccion;
    const melodia = melodiaCuantizada(elegido.notas, ton);
    if (!melodia) return null;

    return {
      nombre: nombre || 'Sin nombre',
      tonica: ton.tonica,
      modo: ton.modo,
      // @deprecated Nadie lo lee (visto en diciembre de 2026); se conserva como referencia.
      confianzaTonalidad: redondear(ton.correlacion),
      bpm: bpm,
      compas: [compas.num, compas.den],
      pulsosCompas: pulsosCompas,
      programaMelodia: elegido.notas[0] ? elegido.notas[0].programa : 0,
      melodiaClave: elegido.clave || TODAS,
      melodiaAutomatica: automatica,
      melodia: melodia,
      frases: segmentarFrases(melodia, pulsosCompas),
      acordes: extraerAcordes(tonales, ton.tonica, pulsosCompas),
      // @deprecated Nadie lo lee (visto en diciembre de 2026); se conserva como referencia.
      duracionPulsos: redondear(Math.max.apply(null, tonales.map(function (n) { return n.inicioPulso + n.durPulsos; }))),
    };
  }

  const API = {
    analizar: analizar,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.AnalisisCancion = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
