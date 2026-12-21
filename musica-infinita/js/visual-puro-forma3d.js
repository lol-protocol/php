/*
 * Visualizaciones puras: proyección 3D de la curva de Lissajous y el túnel de anillos.
 *
 * Navegador y Node. visual-puro.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { acotar } = enNode ? require('./visual-puro-ajustes.js') : raiz.VisualPuroAjustes;

  /**
   * Proyecta un punto 3D (x, y, z) girado angX alrededor de X y angY alrededor de Y, con
   * perspectiva a `dist` unidades de la cámara. Devuelve {x, y, z, escala}: x e y en el
   * plano de la pantalla (centrado en 0), z la profundidad ya girada y escala 1 a la
   * distancia de referencia.
   */
  function proyectar(x, y, z, angX, angY, dist) {
    const cy = Math.cos(angY);
    const sy = Math.sin(angY);
    const x1 = x * cy + z * sy;
    const z1 = -x * sy + z * cy;
    const cx = Math.cos(angX);
    const sx = Math.sin(angX);
    const y1 = y * cx - z1 * sx;
    const z2 = y * sx + z1 * cx;
    const d = dist == null ? 3 : dist;
    const escala = d / Math.max(0.2, d + z2);
    return { x: x1 * escala, y: y1 * escala, z: z2, escala: escala };
  }

  /**
   * La curva de Lissajous 3D de una señal estéreo: x = izquierda, y = derecha y z = la
   * izquierda `retardo` muestras después. Escribe los puntos proyectados en out (x, y, z por
   * punto, en un Float32Array) y devuelve cuántos. `ganancia` normaliza la amplitud.
   */
  function curvaLissajous3d(izq, der, retardo, angX, angY, ganancia, out, dist) {
    const n = izq.length;
    let k = 0;
    for (let i = 0; i < n; i++) {
      const p = proyectar(izq[i] * ganancia, der[i] * ganancia, izq[(i + retardo) % n] * ganancia, angX, angY, dist);
      out[k++] = p.x;
      out[k++] = p.y;
      out[k++] = p.z;
    }
    return n;
  }

  /** Ganancia para que la señal ocupe la pantalla: 1/pico, sin pasar de 6 ni bajar de 1. */
  function gananciaAuto(izq, der) {
    let pico = 0.05;
    for (let i = 0; i < izq.length; i++) {
      const a = Math.abs(izq[i]);
      const b = Math.abs(der[i]);
      if (a > pico) pico = a;
      if (b > pico) pico = b;
    }
    return acotar(0.9 / pico, 1, 6);
  }

  /** Los anillos de un túnel: z va de 0 (lejos, en el centro) a 1 (encima, fuera de la pantalla). */
  function crearTunel(n) {
    const z = new Float32Array(n);
    for (let i = 0; i < n; i++) z[i] = i / n;
    return { n: n, z: z, giro: 0 };
  }

  /** Avanza los anillos `dt` segundos a `velocidad` (profundidades por segundo); al pasar de 1 vuelven al fondo. */
  function pasoTunel(est, dt, velocidad) {
    const d = Math.max(0, dt) * Math.max(0, velocidad);
    for (let i = 0; i < est.n; i++) {
      let z = est.z[i] + d;
      z -= Math.floor(z);
      est.z[i] = z;
    }
    est.giro = (est.giro + d * 0.9) % (Math.PI * 2);
    return est;
  }

  /**
   * Cómo se ve un anillo a profundidad z: su radio (0..1 del radio máximo) crece como en
   * perspectiva, y su opacidad entra y sale de a poco (nunca aparece ni desaparece de golpe,
   * para que el túnel no parpadee).
   */
  function anilloTunel(z) {
    const zz = acotar(z, 0, 1);
    return { r: Math.pow(zz, 2.2), alfa: Math.max(0, Math.min(1, zz / 0.12, (1 - zz) / 0.15)) };
  }

  const API = {
    proyectar: proyectar,
    curvaLissajous3d: curvaLissajous3d,
    gananciaAuto: gananciaAuto,
    crearTunel: crearTunel,
    pasoTunel: pasoTunel,
    anilloTunel: anilloTunel,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.VisualPuroForma3d = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
