/*
 * Matrices 4x4 para el visor, en columna mayor (como las espera WebGL). Funciones puras: corren en el
 * navegador (<script>, como AstrosVisor.matrices) y en Node (require).
 */
(function (raiz) {
  'use strict';

  function identidad() {
    return new Float32Array([1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1]);
  }

  function mult(a, b) {
    const o = new Float32Array(16);
    for (let c = 0; c < 4; c++) {
      for (let r = 0; r < 4; r++) {
        let s = 0;
        for (let k = 0; k < 4; k++) s += a[k * 4 + r] * b[c * 4 + k];
        o[c * 4 + r] = s;
      }
    }
    return o;
  }

  function rotX(t) {
    const c = Math.cos(t), s = Math.sin(t);
    return new Float32Array([1, 0, 0, 0, 0, c, s, 0, 0, -s, c, 0, 0, 0, 0, 1]);
  }

  function rotY(t) {
    const c = Math.cos(t), s = Math.sin(t);
    return new Float32Array([c, 0, -s, 0, 0, 1, 0, 0, s, 0, c, 0, 0, 0, 0, 1]);
  }

  function escalar(k) {
    return new Float32Array([k, 0, 0, 0, 0, k, 0, 0, 0, 0, k, 0, 0, 0, 0, 1]);
  }

  function trasladar(z) {
    const m = identidad();
    m[14] = z;
    return m;
  }

  function perspectiva(fovy, aspecto, cerca, lejos) {
    const t = 1 / Math.tan(fovy / 2);
    return new Float32Array([
      t / aspecto, 0, 0, 0,
      0, t, 0, 0,
      0, 0, (lejos + cerca) / (cerca - lejos), -1,
      0, 0, (2 * lejos * cerca) / (cerca - lejos), 0
    ]);
  }

  // El modelo de un astro: girado `giro` radianes sobre su eje y, después, con el eje inclinado `inclinacion`.
  function inclinadoYGirado(inclinacion, giro) {
    return mult(rotX(inclinacion), rotY(giro));
  }

  // Parte de rotación 3x3 de una 4x4, en el orden que pide uniform mat3.
  function rotacion3(m) {
    return new Float32Array([m[0], m[1], m[2], m[4], m[5], m[6], m[8], m[9], m[10]]);
  }

  const API = { identidad: identidad, mult: mult, rotX: rotX, rotY: rotY, escalar: escalar, inclinadoYGirado: inclinadoYGirado, trasladar: trasladar, perspectiva: perspectiva, rotacion3: rotacion3 };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    (raiz.AstrosVisor = raiz.AstrosVisor || {}).matrices = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
