/*
 * Texturas procedurales de los astros: relieve, mapas de normales, nubes y anillos.
 * Funciones puras (sin DOM ni WebGL): corren en el navegador (<script>) y en Node (require).
 */
(function (raiz) {
  'use strict';

  const RUIDO = typeof module !== 'undefined' && module.exports
    ? require('./texturas-ruido.js') : raiz.AstrosTexturasRuido;
  const { clamp, suavizar, semillaDe, fbm, muestraEsfera, hexARgb, rampa } = RUIDO;

  const FORMAS = typeof module !== 'undefined' && module.exports
    ? require('./texturas-formas.js') : raiz.AstrosTexturasFormas;
  const { formaCrater, mapaCrateres } = FORMAS;

  // Relieve: la misma forma que el color, con más ganancia para que se note al sombrearla con la luz.
  function perfilRelieve(d) {
    return 0.12 * formaCrater(d);
  }

  // Mapa de alturas del relieve (Float32Array, 0..1, con 0,5 como nivel medio): cráteres de perfil suave
  // más ruido fino. Solo lo tienen los cuerpos de superficie sólida y a la vista: rocosos y helados.
  // Los cráteres salen de la misma semilla que los del color, así que están en el mismo sitio.
  function generarRelieve(astro, ancho, alto) {
    ancho = ancho || 512;
    alto = alto || 256;
    const tx = astro.textura;
    if (tx.tipo !== 'rocoso' && tx.tipo !== 'hielo') return null;
    const semilla = semillaDe(astro.id);
    const crateres = mapaCrateres(astro, ancho, alto, perfilRelieve);
    // Ruido fino del terreno: el hielo es liso (Europa debe verse como hielo con grietas, no arrugado).
    const amplitudDetalle = tx.tipo === 'hielo' ? 0.015 : 0.03;
    const salida = new Float32Array(ancho * alto);
    for (let y = 0; y < alto; y++) {
      const v = (y + 0.5) / alto;
      for (let x = 0; x < ancho; x++) {
        const u = (x + 0.5) / ancho;
        const i = y * ancho + x;
        const detalle = (muestraEsfera(u, v, (tx.escala || 3) * 3, semilla + 21, 4) - 0.5) * amplitudDetalle;
        salida[i] = clamp(0.5 + detalle + crateres[i] * 1.6, 0, 1);
      }
    }
    return salida;
  }

  // Mapa de normales (RGBA, en el plano tangente: x al este, y al norte, z hacia fuera) a partir de un mapa
  // de alturas equirectangular. Las pendientes se miden por radián sobre la esfera (el ancho de un píxel
  // se encoge hacia los polos con el coseno de la latitud). La inclinación se limita para que ni los cráteres
  // más pequeños den una pared vertical. Se calcula en la CPU y con las alturas sin redondear: derivarlas en
  // el shader con dFdx daba píxeles sueltos en el borde de los cráteres.
  // Pendiente máxima (tangente del ángulo): 0,35 son unos 19°. Con más, los cráteres pequeños daban paredes.
  const TOPE_INCLINACION = 0.35;

  function normalesDeAltura(altura, ancho, alto, fuerza) {
    const salida = new Uint8Array(ancho * alto * 4);
    const dx = (2 * Math.PI) / ancho, dy = Math.PI / alto, tope = TOPE_INCLINACION;
    for (let y = 0; y < alto; y++) {
      const cosLat = Math.max(Math.cos(((y + 0.5) / alto - 0.5) * Math.PI), 0.08);
      const ya = Math.max(0, y - 1), yb = Math.min(alto - 1, y + 1);
      for (let x = 0; x < ancho; x++) {
        const xa = (x - 1 + ancho) % ancho, xb = (x + 1) % ancho;
        const hx = (altura[y * ancho + xb] - altura[y * ancho + xa]) / (2 * dx * cosLat);
        const hy = (altura[yb * ancho + x] - altura[ya * ancho + x]) / ((yb - ya) * dy);
        let gx = -fuerza * hx, gy = -fuerza * hy;
        const g = Math.hypot(gx, gy);
        if (g > tope) { gx *= tope / g; gy *= tope / g; }
        const n = Math.sqrt(gx * gx + gy * gy + 1);
        const i = (y * ancho + x) * 4;
        salida[i] = Math.round((gx / n * 0.5 + 0.5) * 255);
        salida[i + 1] = Math.round((gy / n * 0.5 + 0.5) * 255);
        salida[i + 2] = Math.round((1 / n * 0.5 + 0.5) * 255);
        salida[i + 3] = 255;
      }
    }
    return salida;
  }

  // Cuánto se inclina la normal con el relieve. Los cuerpos helados llevan menos que los rocosos, y
  // textura.relieve ajusta astro por astro (1 = lo normal).
  const FUERZA_RELIEVE = 0.04;

  function generarNormales(astro, ancho, alto) {
    ancho = ancho || 512;
    alto = alto || 256;
    const altura = generarRelieve(astro, ancho, alto);
    if (!altura) return null;
    const tx = astro.textura;
    const fuerza = FUERZA_RELIEVE * (tx.relieve == null ? 1 : tx.relieve) * (tx.tipo === 'hielo' ? 0.6 : 1);
    return normalesDeAltura(altura, ancho, alto, fuerza);
  }

  // Capa de nubes aparte (RGBA): el color de las nubes con su opacidad en el canal alfa. Solo si el astro
  // trae capa_nubes; así se puede dibujar sobre el planeta y moverla con su propia deriva.
  function generarCapaNubes(astro, ancho, alto) {
    ancho = ancho || 512;
    alto = alto || 256;
    const tx = astro.textura;
    if (!tx.capa_nubes) return null;
    const semilla = semillaDe(astro.id);
    const color = hexARgb(tx.nubes || '#ffffff');
    const umbral = tx.capa_nubes.umbral == null ? 0.52 : tx.capa_nubes.umbral;
    const salida = new Uint8Array(ancho * alto * 4);
    for (let y = 0; y < alto; y++) {
      const v = (y + 0.5) / alto;
      for (let x = 0; x < ancho; x++) {
        const u = (x + 0.5) / ancho;
        const i = y * ancho + x;
        const nube = muestraEsfera(u, v, 3.2, semilla + 11, 5);
        const alfa = suavizar(clamp((nube - umbral) / 0.12, 0, 1)) * 0.85;
        salida[i * 4] = color[0];
        salida[i * 4 + 1] = color[1];
        salida[i * 4 + 2] = color[2];
        salida[i * 4 + 3] = Math.round(alfa * 255);
      }
    }
    return salida;
  }

  // Anillo: franja 1D de radios interior..exterior, con su propio canal alfa.
  // Devuelve un buffer RGBA de ancho x 1 (la vista lo estira radialmente).
  function generarAnillo(anillos, ancho, opacidadMaxima) {
    ancho = ancho || 512;
    opacidadMaxima = opacidadMaxima == null ? 1 : opacidadMaxima;
    const paleta = anillos.colores.map(hexARgb);
    const semilla = semillaDe('anillo' + anillos.interior + anillos.exterior);
    const salida = new Uint8Array(ancho * 4);
    for (let x = 0; x < ancho; x++) {
      const t = (x + 0.5) / ancho;
      const grano = fbm(t * 60, 0, 0, 4, semilla);
      const c = rampa(paleta, grano);
      salida[x * 4] = Math.round(c[0]);
      salida[x * 4 + 1] = Math.round(c[1]);
      salida[x * 4 + 2] = Math.round(c[2]);
      // Bordes del anillo más transparentes; la franja central es la más densa.
      const borde = Math.min(t, 1 - t) * 4;
      const alfa = clamp(0.35 + 0.65 * grano, 0, 1) * clamp(borde, 0, 1) * opacidadMaxima;
      salida[x * 4 + 3] = Math.round(255 * alfa);
    }
    return salida;
  }

  const API = {
    generarRelieve: generarRelieve,
    TOPE_INCLINACION: TOPE_INCLINACION,
    normalesDeAltura: normalesDeAltura,
    generarNormales: generarNormales,
    generarCapaNubes: generarCapaNubes,
    generarAnillo: generarAnillo
  };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    raiz.AstrosTexturasRelieve = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
