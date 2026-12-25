/*
 * Texturas procedurales de los astros: ruido y semillas, lo que comparten todas las texturas (el color está en color.js).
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

  // Paso suave de 0 a 1 cuando x va de `desde` a `desde + ancho`; fuera de ahí se queda en 0 o en 1. Hay que limitarlo
  // siempre: suavizar() más allá de 1 baja y se vuelve negativo, y así los polos de la Tierra salían negros.
  function transicion(x, desde, ancho) {
    return suavizar(clamp((x - desde) / ancho, 0, 1));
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

  // Valor pseudoaleatorio de una esquina de la rejilla, en [0, 1), desde su mezcla de coordenadas y semilla.
  function valorDeEsquina(mezcla) {
    let h = Math.imul(mezcla ^ (mezcla >>> 13), 1103515245);
    h ^= h >>> 16;
    return (h >>> 0) / 4294967296;
  }

  const PRIMO_X = 374761393, PRIMO_Y = 668265263, PRIMO_Z = 2147483647, PRIMO_SEMILLA = 1274126177;

  // Ruido de valor en 3D, en [0, 1): interpola las 8 esquinas de la celda. Se llama decenas de millones de veces por
  // textura, así que las esquinas van escritas una a una, sin bucles, y cada producto se calcula una sola vez. El
  // orden de las sumas importa: con otro, el redondeo cambia y las texturas dejan de ser las mismas.
  function ruido3(x, y, z, semilla) {
    const ix = Math.floor(x), iy = Math.floor(y), iz = Math.floor(z);
    const fx = suavizar(x - ix), fy = suavizar(y - iy), fz = suavizar(z - iz);
    const gx = 1 - fx, gy = 1 - fy, gz = 1 - fz;
    const p00 = gx * gy, p10 = fx * gy, p01 = gx * fy, p11 = fx * fy;
    const h00 = (Math.imul(ix, PRIMO_X) + Math.imul(iy, PRIMO_Y) + Math.imul(iz, PRIMO_Z) + Math.imul(semilla, PRIMO_SEMILLA)) | 0;
    const h10 = (h00 + PRIMO_X) | 0, h01 = (h00 + PRIMO_Y) | 0, h11 = (h10 + PRIMO_Y) | 0;
    return p00 * gz * valorDeEsquina(h00) + p10 * gz * valorDeEsquina(h10) +
      p01 * gz * valorDeEsquina(h01) + p11 * gz * valorDeEsquina(h11) +
      p00 * fz * valorDeEsquina((h00 + PRIMO_Z) | 0) + p10 * fz * valorDeEsquina((h10 + PRIMO_Z) | 0) +
      p01 * fz * valorDeEsquina((h01 + PRIMO_Z) | 0) + p11 * fz * valorDeEsquina((h11 + PRIMO_Z) | 0);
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

  // Las texturas se recorren fila a fila y piden varios ruidos por píxel: se recuerdan el seno y el coseno de la
  // última longitud y de la última latitud para no repetirlos. NaN no es igual a nada, así que la primera vez se calculan.
  let ultimaU = NaN, cosLon = 0, senLon = 0;
  let ultimaV = NaN, cosLat = 0, senLat = 0;

  // Ruido fbm muestreado en la esfera a partir de (u, v) de la textura equirectangular.
  function muestraEsfera(u, v, escala, semilla, octavas) {
    if (u !== ultimaU) {
      const lon = u * 2 * Math.PI;
      cosLon = Math.cos(lon);
      senLon = Math.sin(lon);
      ultimaU = u;
    }
    if (v !== ultimaV) {
      const lat = (v - 0.5) * Math.PI;
      cosLat = Math.cos(lat);
      senLat = Math.sin(lat);
      ultimaV = v;
    }
    return fbm(
      cosLon * cosLat * escala,
      senLon * cosLat * escala,
      senLat * escala,
      octavas,
      semilla
    );
  }

  // Recorre los píxeles de una textura equirectangular y llama a alPixel(u, v, i): u y v (0 a 1) son el centro del píxel
  // e i, su número de orden.
  function recorrerPixeles(ancho, alto, alPixel) {
    for (let y = 0; y < alto; y++) {
      const v = (y + 0.5) / alto;
      for (let x = 0; x < ancho; x++) alPixel((x + 0.5) / ancho, v, y * ancho + x);
    }
  }

  const API = {
    clamp: clamp,
    suavizar: suavizar,
    transicion: transicion,
    crearRng: crearRng,
    semillaDe: semillaDe,
    ruido3: ruido3,
    fbm: fbm,
    muestraEsfera: muestraEsfera,
    recorrerPixeles: recorrerPixeles
  };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    raiz.AstrosTexturasRuido = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
