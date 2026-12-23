/*
 * MIDI: escritura de un SMF de formato 1 a partir de pistas de notas.
 *
 * Navegador y Node. midi.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { acotar } = enNode ? require('./utilidades.js') : raiz.Utilidades;

  function vlqBytes(v) {
    const pila = [v & 0x7f];
    v >>>= 7;
    while (v > 0) {
      pila.unshift((v & 0x7f) | 0x80);
      v >>>= 7;
    }
    return pila;
  }

  function trozoPista(eventos) {
    // eventos: [{tick, bytes: [...]}], ordenados
    const out = [];
    let previo = 0;
    for (const e of eventos) {
      const d = Math.max(0, Math.round(e.tick) - previo);
      previo += d;
      Array.prototype.push.apply(out, vlqBytes(d));
      Array.prototype.push.apply(out, e.bytes);
    }
    Array.prototype.push.apply(out, [0x00, 0xff, 0x2f, 0x00]);
    return out;
  }

  function bytesTexto(s) {
    const r = [];
    if (typeof TextEncoder !== 'undefined') {
      const u = new TextEncoder().encode(s);
      for (let i = 0; i < u.length; i++) r.push(u[i]);
    } else {
      for (let i = 0; i < s.length; i++) r.push(s.charCodeAt(i) & 0xff);
    }
    return r;
  }

  /**
   * cancion = {
   *   ppq: 480, bpm: 120 | tempos: [{pulso, bpm}], compas: [4, 4],
   *   pistas: [{ nombre, canal, programa, notas: [{nota, inicio, dur, vel, programa?}] }]  // inicio y dur en pulsos
   * }
   */
  function escribir(cancion) {
    const ppq = cancion.ppq || 480;
    const tempos = cancion.tempos || [{ pulso: 0, bpm: cancion.bpm || 120 }];
    const compas = cancion.compas || [4, 4];
    const cab = [0x4d, 0x54, 0x68, 0x64, 0, 0, 0, 6, 0, 1];
    const pistas = [];

    const conductor = [];
    for (const t of tempos) {
      const us = Math.round(60e6 / t.bpm);
      conductor.push({ tick: t.pulso * ppq, orden: 0, bytes: [0xff, 0x51, 0x03, (us >> 16) & 0xff, (us >> 8) & 0xff, us & 0xff] });
    }
    const exp = Math.round(Math.log2(compas[1]));
    conductor.push({ tick: 0, orden: 0, bytes: [0xff, 0x58, 0x04, compas[0], exp, 24, 8] });
    conductor.sort(function (a, c) { return a.tick - c.tick; });
    pistas.push(trozoPista(conductor));

    for (const p of cancion.pistas) {
      const canal = (p.canal || 0) & 15;
      const ev = [];
      if (p.nombre) {
        const n = bytesTexto(p.nombre);
        ev.push({ tick: 0, orden: 0, bytes: [0xff, 0x03].concat(vlqBytes(n.length), n) });
      }
      let programaActual = p.programa;
      if (p.programa != null && canal !== 9) ev.push({ tick: 0, orden: 1, bytes: [0xc0 | canal, p.programa & 127] });
      for (const n of p.notas) {
        const ini = Math.round(n.inicio * ppq);
        // una nota puede traer su propio programa (cambio de instrumento a mitad de pista)
        if (n.programa != null && n.programa !== programaActual && canal !== 9) {
          programaActual = n.programa;
          ev.push({ tick: ini, orden: 1, bytes: [0xc0 | canal, n.programa & 127] });
        }
        const fin = Math.max(ini + 1, Math.round((n.inicio + n.dur) * ppq));
        const vel = acotar(Math.round(n.vel == null ? 90 : n.vel), 1, 127);
        ev.push({ tick: ini, orden: 3, bytes: [0x90 | canal, n.nota & 127, vel] });
        ev.push({ tick: fin, orden: 2, bytes: [0x80 | canal, n.nota & 127, 0] });
      }
      // a igual tick, los apagados antes que los encendidos (una nota repetida no se corta)
      ev.sort(function (a, c) { return a.tick - c.tick || a.orden - c.orden; });
      pistas.push(trozoPista(ev));
    }

    const n = pistas.length;
    cab.push((n >> 8) & 0xff, n & 0xff, (ppq >> 8) & 0xff, ppq & 0xff);
    let total = cab.length;
    for (const p of pistas) total += 8 + p.length;
    const out = new Uint8Array(total);
    out.set(cab, 0);
    let pos = cab.length;
    for (const p of pistas) {
      out.set([0x4d, 0x54, 0x72, 0x6b, (p.length >>> 24) & 0xff, (p.length >> 16) & 0xff, (p.length >> 8) & 0xff, p.length & 0xff], pos);
      out.set(p, pos + 8);
      pos += 8 + p.length;
    }
    return out;
  }

  const API = {
    escribir: escribir,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.MidiEscritura = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
