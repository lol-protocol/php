/*
 * El color de un píxel según el tipo de textura de un astro (rocoso, bandas, nubes, tierra, volcánico, hielo, estrella).
 * Funciones puras (sin DOM ni WebGL): corren en el navegador (<script>) y en Node (require).
 *
 * Cada función recibe el mismo contexto `c` y devuelve el color [r, g, b] sin redondear:
 *   u, v, lat   la posición en la textura (lat: 0 en el ecuador, 1 en los polos) · i  el índice del píxel
 *   astro, tx   el astro y su bloque de textura · semilla  la del astro
 *   paleta, oceano, tierraFirme, fijos   los colores ya pasados a RGB (fijos: los de un solo color, ver coloresFijos)
 *   relieve, marcas   los mapas de cráteres y de volcanes, del tamaño de la textura
 */
(function (raiz) {
  'use strict';

  const esNode = typeof module !== 'undefined' && module.exports;
  const RUIDO = esNode ? require('./ruido.js') : raiz.AstrosTexturasRuido;
  const { clamp, suavizar, muestraEsfera, hexARgb, rampa, temperaturaARgb, mezclar } = RUIDO;
  const FORMAS = esNode ? require('./formas.js') : raiz.AstrosTexturasFormas;
  const { OCTAVAS_TERRENO, INTENSIDAD_VOLCANES } = FORMAS;

  // Mancha elíptica (Gran Mancha Roja, Gran Mancha Oscura): devuelve la mezcla 0..1 en (u, v).
  function mezclaMancha(u, v, mancha) {
    const mu = (mancha.lon / 360 + 1) % 1;
    const mv = 0.5 + mancha.lat / 180;
    let du = Math.abs(u - mu);
    if (du > 0.5) du = 1 - du;
    const dx = du / mancha.rx;
    const dy = (v - mv) / mancha.ry;
    const d = Math.sqrt(dx * dx + dy * dy);
    return suavizar(clamp(1 - d, 0, 1));
  }

  // Color de una estrella: el de su temperatura, con granulación de superficie.
  function pixelEstrella(u, v, base, tx, semilla) {
    const granulos = muestraEsfera(u, v, tx.escala || 5, semilla, 5);
    // Centrado en 1: la estrella conserva su color de cuerpo negro y la granulación solo lo modula.
    const factor = 1 + 0.5 * (granulos - 0.5) * (0.5 + tx.granulos / 10);
    return [base[0] * factor, base[1] * factor, base[2] * factor];
  }

  // Los colores sueltos de un astro, pasados a RGB una sola vez por textura y no en cada píxel. El que falta queda en null.
  function coloresFijos(astro) {
    const tx = astro.textura;
    const rgb = hex => (hex ? hexARgb(hex) : null);
    return {
      dicotomia: rgb(tx.dicotomia),
      casquetes: rgb(tx.casquetes),
      mancha: rgb(tx.mancha && tx.mancha.color),
      hielo: rgb(tx.hielo),
      nubes: rgb(tx.nubes),
      lineas: rgb(tx.lineas),
      // Color propio de la estrella si lo trae (ilustrativo, para distinguirlas); si no, el de su temperatura.
      estrella: tx.tipo === 'estrella' ? rgb(tx.color) || temperaturaARgb(astro.temperatura_superficial_k) : null
    };
  }

  function colorRocoso(c) {
    const { u, v, lat, tx, semilla, paleta } = c;
    const h = muestraEsfera(u, v, tx.escala || 3, semilla, OCTAVAS_TERRENO) + c.relieve[c.i];
    let color = rampa(paleta, clamp(h, 0, 1));
    if (tx.maria) {
      const m = muestraEsfera(u, v, 1.6, semilla + 7, 3);
      if (m > 0.55) color = mezclar(color, paleta[0], 0.45 * suavizar((m - 0.55) / 0.2));
    }
    if (tx.dicotomia) {
      // Un hemisferio oscuro y otro claro, como Jápeto: el oscuro está centrado en u = 0 y el claro en u = 0,5.
      const oscuridad = 0.5 + 0.5 * Math.cos(u * 2 * Math.PI);
      color = mezclar(color, c.fijos.dicotomia, suavizar(clamp((oscuridad - 0.35) / 0.3, 0, 1)) * 0.92);
    }
    if (tx.casquetes && lat > 0.8) {
      color = mezclar(color, c.fijos.casquetes, 0.9 * suavizar((lat - 0.8) / 0.12));
    }
    return color;
  }

  function colorBandas(c) {
    const { u, v, tx, semilla, paleta } = c;
    // deformacion y grano son opcionales: cuánto se ondulan las bandas y cuánto ruido fino llevan.
    const deformacion = (muestraEsfera(u, v, 2, semilla, 3) - 0.5) * (tx.deformacion == null ? 0.8 : tx.deformacion);
    const onda = Math.sin((v * tx.bandas + deformacion) * 2 * Math.PI);
    const grano = (muestraEsfera(u, v, 8, semilla + 3, 3) - 0.5) * (tx.grano == null ? 0.12 : tx.grano);
    let color = rampa(paleta, clamp(0.5 + 0.5 * tx.contraste * onda + grano, 0, 1));
    if (tx.mancha) {
      color = mezclar(color, c.fijos.mancha, mezclaMancha(u, v, tx.mancha));
    }
    return color;
  }

  function colorNubes(c) {
    const { u, v, tx, semilla, paleta } = c;
    const amplitud = tx.bandas_amplitud == null ? 0.12 : tx.bandas_amplitud;
    const bandas = tx.bandas ? amplitud * Math.sin((v * tx.bandas) * 2 * Math.PI) : 0;
    const n = muestraEsfera(u, v, 2.5, semilla, 5) + bandas;
    return rampa(paleta, clamp(n, 0, 1));
  }

  function colorTierra(c) {
    const { u, v, lat, tx, semilla } = c;
    const h = muestraEsfera(u, v, 2.2, semilla, 6);
    let color;
    if (h > 0.5) {
      const detalle = muestraEsfera(u, v, 9, semilla + 5, 3);
      color = rampa(c.tierraFirme, detalle);
    } else {
      const profundidad = clamp((0.5 - h) * 2.4, 0, 1);
      color = rampa(c.oceano, profundidad);
    }
    if (lat > 0.82) {
      color = mezclar(color, c.fijos.hielo, suavizar((lat - 0.82) / 0.1));
    }
    if (!tx.capa_nubes) {
      // Sin capa propia, las nubes van pintadas en el color base.
      const nube = muestraEsfera(u, v, 3.2, semilla + 11, 5);
      const cobertura = suavizar(clamp((nube - 0.52) / 0.12, 0, 1)) * 0.85;
      color = mezclar(color, c.fijos.nubes, cobertura);
    }
    return color;
  }

  function colorVolcanico(c) {
    const { u, v, tx, semilla, paleta } = c;
    const h = muestraEsfera(u, v, tx.escala || 4, semilla, 4);
    let color = rampa(paleta.slice(0, 3), clamp(h * 1.4, 0, 1));
    const marca = clamp(c.marcas[c.i], 0, 1);
    if (marca > 0) {
      color = mezclar(color, paleta[4] || paleta[paleta.length - 1], marca * INTENSIDAD_VOLCANES);
    }
    return color;
  }

  function colorHielo(c) {
    const { u, v, tx, semilla, paleta } = c;
    const h = muestraEsfera(u, v, tx.escala || 4, semilla, OCTAVAS_TERRENO) + c.relieve[c.i];
    let color = rampa(paleta, clamp(h, 0, 1));
    if (tx.lineas) {
      // Grietas: líneas finas donde el ruido cruza un valor, como las de Europa.
      // Pocas octavas y un umbral fino dan curvas largas, no puntos.
      const grieta = Math.abs(muestraEsfera(u, v, (tx.escala || 4) * 1.2, semilla + 9, 2) - 0.5);
      if (grieta < 0.02) {
        color = mezclar(color, c.fijos.lineas, 0.75 * (1 - grieta / 0.02));
      }
    }
    return color;
  }

  function colorEstrella(c) {
    return pixelEstrella(c.u, c.v, c.fijos.estrella, c.tx, c.semilla);
  }

  const COLOR_POR_TIPO = {
    rocoso: colorRocoso,
    bandas: colorBandas,
    nubes: colorNubes,
    tierra: colorTierra,
    volcanico: colorVolcanico,
    hielo: colorHielo,
    estrella: colorEstrella
  };

  const API = { COLOR_POR_TIPO: COLOR_POR_TIPO, coloresFijos: coloresFijos };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    raiz.AstrosTexturasTipos = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
