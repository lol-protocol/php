/*
 * Texturas procedurales de los astros: ruido, semillas y color: lo que comparten todas las texturas.
 * Funciones puras (sin DOM ni WebGL): corren en el navegador (<script>) y en Node (require).
 */
(function (raiz) {
  'use strict';

  function clamp(x, lo, hi) {
    return x < lo ? lo : x > hi ? hi : x;
  }

  function suavizar(t) {
    return t * t * (3 - 2 * t);
  }

  // Generador pseudoaleatorio con semilla (mulberry32): mismo número, mismo dibujo.
  function crearRng(semilla) {
    let s = semilla >>> 0;
    return function () {
      s = (s + 0x6d2b79f5) >>> 0;
      let t = s;
      t = Math.imul(t ^ (t >>> 15), t | 1);
      t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
      return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
  }

  // Semilla estable a partir del id del astro (FNV-1a sobre el texto).
  function semillaDe(texto) {
    let h = 2166136261;
    for (let i = 0; i < texto.length; i++) {
      h ^= texto.charCodeAt(i);
      h = Math.imul(h, 16777619);
    }
    return h >>> 0;
  }

  function hashCelda(ix, iy, iz, semilla) {
    let h = Math.imul(ix, 374761393) + Math.imul(iy, 668265263) +
      Math.imul(iz, 2147483647) + Math.imul(semilla, 1274126177);
    h = Math.imul(h ^ (h >>> 13), 1103515245);
    h ^= h >>> 16;
    return (h >>> 0) / 4294967296;
  }

  // Ruido de valor en 3D, en [0, 1).
  function ruido3(x, y, z, semilla) {
    const ix = Math.floor(x), iy = Math.floor(y), iz = Math.floor(z);
    const fx = suavizar(x - ix), fy = suavizar(y - iy), fz = suavizar(z - iz);
    let r = 0;
    for (let dz = 0; dz < 2; dz++) {
      for (let dy = 0; dy < 2; dy++) {
        for (let dx = 0; dx < 2; dx++) {
          const w = (dx ? fx : 1 - fx) * (dy ? fy : 1 - fy) * (dz ? fz : 1 - fz);
          r += w * hashCelda(ix + dx, iy + dy, iz + dz, semilla);
        }
      }
    }
    return r;
  }

  // Suma de octavas de ruido, normalizada a [0, 1).
  function fbm(x, y, z, octavas, semilla) {
    let suma = 0, amp = 0.5, frec = 1, norma = 0;
    for (let i = 0; i < octavas; i++) {
      suma += amp * ruido3(x * frec, y * frec, z * frec, semilla + i * 101);
      norma += amp;
      amp *= 0.5;
      frec *= 2;
    }
    return suma / norma;
  }

  // Ruido fbm muestreado en la esfera a partir de (u, v) de la textura equirectangular.
  function muestraEsfera(u, v, escala, semilla, octavas) {
    const lon = u * 2 * Math.PI;
    const lat = (v - 0.5) * Math.PI;
    const cl = Math.cos(lat);
    return fbm(
      Math.cos(lon) * cl * escala,
      Math.sin(lon) * cl * escala,
      Math.sin(lat) * escala,
      octavas,
      semilla
    );
  }

  function hexARgb(hex) {
    const h = hex.replace('#', '');
    return [
      parseInt(h.slice(0, 2), 16),
      parseInt(h.slice(2, 4), 16),
      parseInt(h.slice(4, 6), 16)
    ];
  }

  // Interpola una paleta (lista de colores RGB) con t en [0, 1].
  function rampa(paleta, t) {
    const n = paleta.length - 1;
    const p = clamp(t, 0, 0.999999) * n;
    const i = Math.floor(p);
    const f = p - i;
    const a = paleta[i];
    const b = paleta[Math.min(i + 1, n)];
    return [
      a[0] + (b[0] - a[0]) * f,
      a[1] + (b[1] - a[1]) * f,
      a[2] + (b[2] - a[2]) * f
    ];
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

  function mezclar(color, otro, t) {
    return [
      color[0] + (otro[0] - color[0]) * t,
      color[1] + (otro[1] - color[1]) * t,
      color[2] + (otro[2] - color[2]) * t
    ];
  }

  const API = {
    clamp: clamp,
    suavizar: suavizar,
    crearRng: crearRng,
    semillaDe: semillaDe,
    ruido3: ruido3,
    fbm: fbm,
    muestraEsfera: muestraEsfera,
    hexARgb: hexARgb,
    rampa: rampa,
    temperaturaARgb: temperaturaARgb,
    mezclar: mezclar
  };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    raiz.AstrosTexturasRuido = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
