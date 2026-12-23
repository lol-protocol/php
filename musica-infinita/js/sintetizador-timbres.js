/*
 * Sintetizador: los timbres de los instrumentos sostenidos (cuerdas, pad, coro, órgano, metal, caña,
 * flauta, cuadrada, bajo sintético y sierra) y la envolvente de cada uno.
 *
 * Navegador y Node. sintetizador-interno.js los usa al tocar un instrumento sostenido.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;

  // Envolvente de los instrumentos sostenidos: [ataque, caída, nivel sostenido, liberación]. Los
  // tiempos van en segundos y el nivel sostenido es una fracción de la amplitud de la nota.
  const ENVOLVENTES = {
    cuerdas: [0.18, 0.3, 0.85, 0.5],
    pad: [0.7, 1, 0.8, 1.6],
    coro: [0.3, 0.4, 0.8, 0.8],
    organo: [0.01, 0.1, 0.95, 0.08],
    metal: [0.05, 0.25, 0.7, 0.2],
    cana: [0.04, 0.2, 0.8, 0.12],
    flauta: [0.06, 0.2, 0.85, 0.15],
    cuadrada: [0.005, 0.15, 0.6, 0.06],
    sierra: [0.01, 0.2, 0.7, 0.1],
    bajoSinte: [0.005, 0.25, 0.6, 0.08],
  };
  const ENVOLVENTE_POR_OMISION = [0.02, 0.2, 0.7, 0.2];

  // Cada timbre sostenido recibe `c` con lo que necesita para armar sus osciladores: `osc(forma,
  // desafinación, nivel)` agrega un oscilador a la salida filtrada, `vibrato(profundidad, retardo,
  // velocidad)` los modula a todos los que ya existen, `salida` es el filtro de la voz y `g` su ganancia.
  const TIMBRES = {
    cuerdas: function (c) {
      c.osc('sawtooth', -7, 0.4);
      c.osc('sawtooth', 6, 0.4);
      c.osc('sawtooth', 0, 0.3);
      c.salida.frequency.setValueAtTime(c.f * 2, c.t);
      c.salida.frequency.linearRampToValueAtTime(Math.min(9000, c.f * (4 + c.vel * 4)), c.t + c.ataque * 1.5);
      c.vibrato(9, 0.3, 5.5);
    },
    pad: function (c) {
      const ctx = c.motor.ctx;
      c.osc('sawtooth', -11, 0.3);
      c.osc('sawtooth', 9, 0.3);
      c.osc(c.motor.onda('suave'), 0, 0.5);
      c.salida.frequency.setValueAtTime(400, c.t);
      c.salida.frequency.linearRampToValueAtTime(Math.min(4000, c.f * 3 + 600), c.t + c.ataque * 2);
      const lfo = ctx.createOscillator();
      lfo.frequency.value = 0.15;
      const lg = ctx.createGain();
      lg.gain.value = 250;
      lfo.connect(lg);
      lg.connect(c.salida.frequency);
      c.fuentes.push(lfo);
    },
    coro: function (c) {
      const ctx = c.motor.ctx;
      c.osc('sawtooth', -8, 0.35);
      c.osc('sawtooth', 8, 0.35);
      // formantes de "a"
      c.salida.type = 'bandpass';
      c.salida.frequency.value = 800;
      c.salida.Q.value = 2;
      const f2 = ctx.createBiquadFilter();
      f2.type = 'bandpass';
      f2.frequency.value = 1200;
      f2.Q.value = 3;
      const g2 = ctx.createGain();
      g2.gain.value = 0.6;
      // segunda vía en paralelo para el segundo formante
      const o3 = ctx.createOscillator();
      o3.type = 'sawtooth';
      o3.frequency.value = c.f;
      o3.connect(f2);
      f2.connect(g2);
      g2.connect(c.g);
      c.fuentes.push(o3);
      c.vibrato(7, 0.2, 5);
    },
    organo: function (c) {
      c.osc(c.motor.onda('organo'), 0, 0.8);
      c.osc(c.motor.onda('organo'), 4, 0.3);
      c.salida.frequency.value = 9000;
      c.vibrato(4, 0, 6.5);
    },
    metal: function (c) {
      c.osc('sawtooth', 0, 0.6);
      c.osc('sawtooth', 5, 0.3);
      c.salida.frequency.setValueAtTime(c.f * 1.2, c.t);
      c.salida.frequency.linearRampToValueAtTime(Math.min(8000, c.f * (3 + c.vel * 5)), c.t + 0.08);
      c.salida.frequency.setTargetAtTime(c.f * 3, c.t + 0.1, 0.3);
      c.vibrato(6, 0.3, 5);
    },
    cana: function (c) {
      c.osc(c.motor.onda('clarinete'), 0, 0.8);
      c.salida.frequency.value = Math.min(7000, c.f * 5);
      c.vibrato(6, 0.25, 5.2);
    },
    flauta: function (c) {
      const ctx = c.motor.ctx;
      c.osc('sine', 0, 0.8);
      c.osc('triangle', 0, 0.18);
      c.salida.frequency.value = Math.min(9000, c.f * 6);
      c.vibrato(10, 0.2, 5);
      // soplo
      const nb = c.motor.bufferRuido();
      const ns = ctx.createBufferSource();
      ns.buffer = nb;
      ns.loop = true;
      const nf = ctx.createBiquadFilter();
      nf.type = 'bandpass';
      nf.frequency.value = c.f * 2;
      nf.Q.value = 3;
      const ng = ctx.createGain();
      ng.gain.value = 0.05;
      ns.connect(nf);
      nf.connect(ng);
      ng.connect(c.salida);
      c.fuentes.push(ns);
    },
    cuadrada: function (c) {
      c.osc(c.motor.onda('pulso25'), 0, 0.5);
      c.salida.frequency.value = 12000;
      c.vibrato(8, 0.35, 6);
    },
    bajoSinte: function (c) {
      c.osc('sawtooth', 0, 0.55);
      c.osc('square', -1200, 0.35);
      c.salida.Q.value = 4;
      c.salida.frequency.setValueAtTime(2200, c.t);
      c.salida.frequency.setTargetAtTime(280, c.t + 0.005, 0.09);
    },
    sierra: function (c) {
      c.osc('sawtooth', -5, 0.45);
      c.osc('sawtooth', 5, 0.45);
      c.salida.frequency.value = Math.min(6000, c.f * 6);
      c.vibrato(10, 0.3, 5.5);
    },
  };

  const API = { ENVOLVENTES: ENVOLVENTES, ENVOLVENTE_POR_OMISION: ENVOLVENTE_POR_OMISION, TIMBRES: TIMBRES };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.SintetizadorTimbres = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
