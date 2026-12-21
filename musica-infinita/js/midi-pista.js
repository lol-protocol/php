/*
 * MIDI: lectura de una pista (eventos) y el reloj que pasa de ticks a segundos con el mapa de tempos.
 *
 * Navegador y Node. midi.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { TEMPO_POR_OMISION, Lector } = enNode ? require('./midi-bytes.js') : raiz.MidiBytes;

  function leerPista(b, desde, fin, indice) {
    const r = new Lector(b, desde, fin);
    const eventos = [];
    let tick = 0;
    let estado = 0;
    while (r.pos < r.fin) {
      tick += r.vlq();
      let st = r.b[r.pos];
      if (st & 0x80) {
        r.pos++;
      } else {
        if (!estado) throw new Error('Running status sin estado previo en la pista ' + indice);
        st = estado;
      }
      if (st === 0xff) {
        const tipo = r.u8();
        const largo = r.vlq();
        const datos = r.trozo(largo);
        eventos.push({ tick: tick, tipo: 'meta', meta: tipo, datos: datos });
        if (tipo === 0x2f) break; // fin de pista
        // La norma dice que meta-eventos y sysex anulan el running status, pero hay
        // archivos que lo siguen usando después de ellos: se conserva, que es más tolerante.
      } else if (st === 0xf0 || st === 0xf7) {
        const largo = r.vlq();
        r.trozo(largo);
      } else {
        const hi = st & 0xf0;
        const canal = st & 0x0f;
        estado = st;
        // un byte de datos MIDI es de 7 bits: uno con el bit alto puesto es un archivo dañado, y se enmascara
        // para que no salgan notas o velocidades fuera de 0..127
        const d1 = r.u8() & 0x7f;
        const d2 = hi === 0xc0 || hi === 0xd0 ? 0 : r.u8() & 0x7f;
        eventos.push({ tick: tick, tipo: hi, canal: canal, d1: d1, d2: d2 });
      }
    }
    return eventos;
  }

  // Convierte ticks a segundos con un mapa de tempos ordenado.
  function crearReloj(tempos, division) {
    const tramos = [];
    let seg = 0;
    let tickPrevio = 0;
    let uspq = TEMPO_POR_OMISION;
    const porSmpte = division < 0;
    let ticksPorSegundo = 0;
    if (porSmpte) {
      const fps = -(division >> 8);
      const tpf = division & 0xff;
      ticksPorSegundo = (fps === 29 ? 29.97 : fps) * tpf;
    }
    for (const t of tempos) {
      if (!porSmpte) seg += ((t.tick - tickPrevio) * uspq) / 1e6 / division;
      tramos.push({ tick: t.tick, seg: seg, uspq: t.uspq });
      tickPrevio = t.tick;
      uspq = t.uspq;
    }
    return function (tick) {
      if (porSmpte) return tick / ticksPorSegundo;
      let tramo = null;
      // búsqueda binaria del último tramo que empieza antes de tick
      let lo = 0;
      let hi = tramos.length - 1;
      while (lo <= hi) {
        const m = (lo + hi) >> 1;
        if (tramos[m].tick <= tick) {
          tramo = tramos[m];
          lo = m + 1;
        } else {
          hi = m - 1;
        }
      }
      if (!tramo) return (tick * TEMPO_POR_OMISION) / 1e6 / division;
      return tramo.seg + ((tick - tramo.tick) * tramo.uspq) / 1e6 / division;
    };
  }

  const API = {
    leerPista: leerPista,
    crearReloj: crearReloj,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.MidiPista = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
