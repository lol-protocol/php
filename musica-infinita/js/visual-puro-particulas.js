/*
 * Visualizaciones puras: sistema de partículas.
 *
 * Navegador y Node. visual-puro.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;

  /** Sistema de partículas de tamaño fijo (un anillo: la más vieja cede su lugar). */
  function crearParticulas(max) {
    const n = max || 700;
    return {
      max: n,
      x: new Float32Array(n),
      y: new Float32Array(n),
      vx: new Float32Array(n),
      vy: new Float32Array(n),
      vida: new Float32Array(n), // segundos que le quedan; 0 es libre
      vidaMax: new Float32Array(n),
      tam: new Float32Array(n),
      matiz: new Float32Array(n),
      siguiente: 0,
    };
  }

  function emitir(s, p) {
    const i = s.siguiente;
    s.siguiente = (i + 1) % s.max;
    s.x[i] = p.x;
    s.y[i] = p.y;
    s.vx[i] = p.vx || 0;
    s.vy[i] = p.vy || 0;
    s.vida[i] = s.vidaMax[i] = Math.max(0.05, p.vida || 1);
    s.tam[i] = p.tam || 3;
    s.matiz[i] = p.matiz || 0;
    return i;
  }

  /** Avanza dt segundos. opciones: {gravedad (px/s², positiva cae), arrastre (0..1 por s), ancho, alto}. */
  function pasoParticulas(s, dt, opciones) {
    const o = opciones || {};
    const g = o.gravedad == null ? 0 : o.gravedad;
    const arr = Math.pow(1 - (o.arrastre == null ? 0.4 : o.arrastre), dt);
    for (let i = 0; i < s.max; i++) {
      if (s.vida[i] <= 0) continue;
      s.vida[i] -= dt;
      if (s.vida[i] <= 0) {
        s.vida[i] = 0;
        continue;
      }
      s.vy[i] += g * dt;
      s.vx[i] *= arr;
      s.vy[i] *= arr;
      s.x[i] += s.vx[i] * dt;
      s.y[i] += s.vy[i] * dt;
      if (o.ancho != null && (s.x[i] < -50 || s.x[i] > o.ancho + 50 || s.y[i] < -50 || s.y[i] > o.alto + 50)) s.vida[i] = 0;
    }
  }

  function vivas(s) {
    let n = 0;
    for (let i = 0; i < s.max; i++) if (s.vida[i] > 0) n++;
    return n;
  }

  /** De 0 a 1: cuánta vida le queda a la partícula i. */
  function vidaRelativa(s, i) {
    return s.vidaMax[i] > 0 ? s.vida[i] / s.vidaMax[i] : 0;
  }

  const API = {
    crearParticulas: crearParticulas,
    emitir: emitir,
    pasoParticulas: pasoParticulas,
    vivas: vivas,
    vidaRelativa: vidaRelativa,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.VisualPuroParticulas = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
