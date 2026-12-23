/*
 * Utilidades de conducción de voces: dónde cae cada acorde y cada nota, y los eventos de un MIDI.
 *
 * Funciones puras. Las usa generador.js. Depende de teoria.js y de progresiones.js.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const T = enNode ? require('./teoria.js') : raiz.Teoria;
  const { GRADO_MIN, GRADO_MAX } = enNode ? require('./progresiones.js') : raiz.Progresiones;
  const { CANAL_BATERIA, acotar } = enNode ? require('./utilidades.js') : raiz.Utilidades;

  function esTiempoFuerte(p, pc) {
    if (Math.abs(p - Math.round(p)) > 1e-6) return false;
    const b = T.mod(Math.round(p), pc);
    return b === 0 || (pc === 4 && b === 2);
  }

  function acordeEnLista(acordes, p) {
    let r = null;
    for (const a of acordes) if (a.inicio <= p + 1e-6) r = a;
    return r;
  }

  /** El grado más cercano a g cuya nota pertenece al acorde. */
  /** La tónica (grado 0 o 7) más cercana a g. */
  function cercaDeTonica(g) {
    return acotar(Math.round(g / 7) * 7, 0, 7);
  }

  function notaDeAcordeCercana(g, ac, sec, modo) {
    modo = modo || sec.modo;
    const pcs = T.notasAcorde(T.mod(sec.tonica + ac.raizRel, 12), ac.tipo);
    for (let d = 0; d <= 3; d++) {
      for (const s of d === 0 ? [0] : [-d, d]) {
        const cand = g + s;
        if (cand < GRADO_MIN || cand > GRADO_MAX) continue;
        if (pcs.indexOf(T.mod(T.notaDeGrado(cand, 0, sec.tonica, modo), 12)) >= 0) return cand;
      }
    }
    return g;
  }

  function centrar(notas) {
    if (!notas.length) return;
    let s = 0;
    for (const n of notas) s += n.g;
    const media = s / notas.length;
    const objetivo = 4;
    const despl = Math.round((objetivo - media) / 7) * 7;
    if (despl) for (const n of notas) n.g += despl;
  }

  /** Voicing del acorde cerca del anterior (conducción de voces), entre mi3 y sol4. */
  function conducir(previo, pcs) {
    const candidatos = [];
    for (let inv = 0; inv < pcs.length; inv++) {
      const orden = pcs.slice(inv).concat(pcs.slice(0, inv));
      for (const base of [52, 55, 58]) {
        const v = [];
        let n = base;
        for (const pc of orden) {
          while (T.mod(n, 12) !== pc) n++;
          v.push(n);
          n++;
        }
        if (v[v.length - 1] <= 79) candidatos.push(v);
      }
    }
    if (!previo) return candidatos.sort(function (a, b) { return Math.abs(a[0] - 57) - Math.abs(b[0] - 57); })[0];
    let mejor = null;
    let costo = Infinity;
    for (const v of candidatos) {
      let c = 0;
      for (let i = 0; i < v.length; i++) {
        const q = previo[Math.min(i, previo.length - 1)];
        c += Math.abs(v[i] - q);
      }
      c += Math.abs(v[0] - 57) * 0.3; // que no se aleje del centro
      if (c < costo) {
        costo = c;
        mejor = v;
      }
    }
    return mejor;
  }

  /**
   * Toca una canción tal cual (sin generar): los eventos de un MIDI leído, desde t0.
   * Útil para escuchar un MIDI propio con el sintetizador y la visualización.
   */
  function eventosDeMidi(midi, t0) {
    return midi.notas.map(function (n) {
      return {
        t: t0 + n.inicio,
        dur: Math.max(0.03, n.dur),
        nota: n.nota,
        vel: n.vel,
        canal: n.canal,
        voz: n.canal === CANAL_BATERIA ? 'bateria' : 'midi',
        programa: n.programa,
      };
    });
  }

  const API = {
    esTiempoFuerte: esTiempoFuerte,
    acordeEnLista: acordeEnLista,
    cercaDeTonica: cercaDeTonica,
    notaDeAcordeCercana: notaDeAcordeCercana,
    centrar: centrar,
    conducir: conducir,
    eventosDeMidi: eventosDeMidi,
  };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    raiz.Voces = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
