/*
 * El color de las texturas de los astros: pasar de hexadecimal a RGB, mezclar, recorrer una paleta y el color de una estrella
 * según su temperatura. Funciones puras (sin DOM ni WebGL): corren en el navegador (<script>) y en Node (require).
 */
(function (raiz) {
  'use strict';

  const esNode = typeof module !== 'undefined' && module.exports;
  const { clamp } = esNode ? require('./ruido.js') : raiz.AstrosTexturasRuido;

  function hexARgb(hex) {
    const h = hex.replace('#', '');
    return [
      parseInt(h.slice(0, 2), 16),
      parseInt(h.slice(2, 4), 16),
      parseInt(h.slice(4, 6), 16)
    ];
  }

  // Entre dos colores: t = 0 da el primero y t = 1, el segundo.
  function mezclar(color, otro, t) {
    return [
      color[0] + (otro[0] - color[0]) * t,
      color[1] + (otro[1] - color[1]) * t,
      color[2] + (otro[2] - color[2]) * t
    ];
  }

  // Interpola una paleta (lista de colores RGB) con t en [0, 1].
  function rampa(paleta, t) {
    const n = paleta.length - 1;
    const p = clamp(t, 0, 0.999999) * n;
    const i = Math.floor(p);
    return mezclar(paleta[i], paleta[Math.min(i + 1, n)], p - i);
  }

  // Color de un cuerpo negro a la temperatura dada en kelvin (aproximación de Tanner Helland).
  function temperaturaARgb(kelvin) {
    const t = clamp(kelvin, 1000, 40000) / 100;
    let r, g, b;
    if (t <= 66) {
      r = 255;
      g = 99.4708025861 * Math.log(t) - 161.1195681661;
    } else {
      r = 329.698727446 * Math.pow(t - 60, -0.1332047592);
      g = 288.1221695283 * Math.pow(t - 60, -0.0755148492);
    }
    if (t >= 66) {
      b = 255;
    } else if (t <= 19) {
      b = 0;
    } else {
      b = 138.5177312231 * Math.log(t - 10) - 305.0447927307;
    }
    return [clamp(Math.round(r), 0, 255), clamp(Math.round(g), 0, 255), clamp(Math.round(b), 0, 255)];
  }

  const API = { hexARgb: hexARgb, mezclar: mezclar, rampa: rampa, temperaturaARgb: temperaturaARgb };

  if (esNode) {
    module.exports = API;
  } else {
    raiz.AstrosTexturasColor = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
