/*
 * Texturas procedurales de los astros. Funciones puras: no tocan el DOM ni WebGL,
 * así que corren igual en el navegador (se cargan como <script>) y en Node (require).
 *
 * Cada textura es un mapa equirectangular RGBA (una imagen de ancho x alto, con la
 * longitud en x y la latitud en y). El ruido se muestrea sobre la esfera, no sobre el
 * plano, así que la textura no tiene costura en el meridiano ni se estira en los polos.
 */
(function (raiz) {
  'use strict';

  const esNode = typeof module !== 'undefined' && module.exports;
  const RUIDO = esNode ? require('./texturas-ruido.js') : raiz.AstrosTexturasRuido;
  const { clamp, suavizar, crearRng, semillaDe, ruido3, fbm, muestraEsfera, hexARgb, rampa, temperaturaARgb, mezclar } = RUIDO;
  const FORMAS = esNode ? require('./texturas-formas.js') : raiz.AstrosTexturasFormas;
  const { formaCrater, valorCrater, DENSIDAD_CRATERES, OCTAVAS_TERRENO, estamparCrateres, mapaCrateres, DENSIDAD_VOLCANES, INTENSIDAD_VOLCANES, perfilVolcan, estamparVolcanes } = FORMAS;
  const RELIEVE = esNode ? require('./texturas-relieve.js') : raiz.AstrosTexturasRelieve;
  const { generarRelieve, TOPE_INCLINACION, normalesDeAltura, generarNormales, generarCapaNubes, generarAnillo } = RELIEVE;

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

  // Dibuja un astro en un buffer RGBA (Uint8Array de ancho * alto * 4).
  function generarTextura(astro, ancho, alto) {
    ancho = ancho || 512;
    alto = alto || 256;
    const tx = astro.textura;
    const semilla = semillaDe(astro.id);
    const rng = crearRng(semilla);
    const salida = new Uint8Array(ancho * alto * 4);
    const paleta = (tx.colores || []).map(hexARgb);
    const relieve = mapaCrateres(astro, ancho, alto);
    const marcas = new Float32Array(ancho * alto);

    const oceano = (tx.oceano || []).map(hexARgb);
    const tierraFirme = (tx.tierra || []).map(hexARgb);
    if (tx.tipo === 'volcanico') {
      estamparVolcanes(marcas, ancho, alto, tx.volcanes || 0, rng);
    }
    for (let y = 0; y < alto; y++) {
      const v = (y + 0.5) / alto;
      const lat = Math.abs(v - 0.5) * 2; // 0 en el ecuador, 1 en los polos
      for (let x = 0; x < ancho; x++) {
        const u = (x + 0.5) / ancho;
        const i = y * ancho + x;
        let c;

        switch (tx.tipo) {
          case 'rocoso': {
            const h = muestraEsfera(u, v, tx.escala || 3, semilla, OCTAVAS_TERRENO) + relieve[i];
            c = rampa(paleta, clamp(h, 0, 1));
            if (tx.maria) {
              const m = muestraEsfera(u, v, 1.6, semilla + 7, 3);
              if (m > 0.55) c = mezclar(c, paleta[0], 0.45 * suavizar((m - 0.55) / 0.2));
            }
            if (tx.dicotomia) {
              // Un hemisferio oscuro y otro claro, como Jápeto: el oscuro está centrado en u = 0 y el claro en u = 0,5.
              const oscuridad = 0.5 + 0.5 * Math.cos(u * 2 * Math.PI);
              c = mezclar(c, hexARgb(tx.dicotomia), suavizar(clamp((oscuridad - 0.35) / 0.3, 0, 1)) * 0.92);
            }
            if (tx.casquetes && lat > 0.8) {
              c = mezclar(c, hexARgb(tx.casquetes), 0.9 * suavizar((lat - 0.8) / 0.12));
            }
            break;
          }
          case 'bandas': {
            // deformacion y grano son opcionales: cuánto se ondulan las bandas y cuánto ruido fino llevan.
            const deformacion = (muestraEsfera(u, v, 2, semilla, 3) - 0.5) * (tx.deformacion == null ? 0.8 : tx.deformacion);
            const onda = Math.sin((v * tx.bandas + deformacion) * 2 * Math.PI);
            const grano = (muestraEsfera(u, v, 8, semilla + 3, 3) - 0.5) * (tx.grano == null ? 0.12 : tx.grano);
            c = rampa(paleta, clamp(0.5 + 0.5 * tx.contraste * onda + grano, 0, 1));
            if (tx.mancha) {
              c = mezclar(c, hexARgb(tx.mancha.color), mezclaMancha(u, v, tx.mancha));
            }
            break;
          }
          case 'nubes': {
            const amplitud = tx.bandas_amplitud == null ? 0.12 : tx.bandas_amplitud;
            const bandas = tx.bandas ? amplitud * Math.sin((v * tx.bandas) * 2 * Math.PI) : 0;
            const n = muestraEsfera(u, v, 2.5, semilla, 5) + bandas;
            c = rampa(paleta, clamp(n, 0, 1));
            break;
          }
          case 'tierra': {
            const h = muestraEsfera(u, v, 2.2, semilla, 6);
            if (h > 0.5) {
              const detalle = muestraEsfera(u, v, 9, semilla + 5, 3);
              c = rampa(tierraFirme, detalle);
            } else {
              const profundidad = clamp((0.5 - h) * 2.4, 0, 1);
              c = rampa(oceano, profundidad);
            }
            if (lat > 0.82) {
              c = mezclar(c, hexARgb(tx.hielo), suavizar((lat - 0.82) / 0.1));
            }
            if (!tx.capa_nubes) {
              // Sin capa propia, las nubes van pintadas en el color base.
              const nube = muestraEsfera(u, v, 3.2, semilla + 11, 5);
              const cobertura = suavizar(clamp((nube - 0.52) / 0.12, 0, 1)) * 0.85;
              c = mezclar(c, hexARgb(tx.nubes), cobertura);
            }
            break;
          }
          case 'volcanico': {
            const h = muestraEsfera(u, v, tx.escala || 4, semilla, 4);
            c = rampa(paleta.slice(0, 3), clamp(h * 1.4, 0, 1));
            const marca = clamp(marcas[i], 0, 1);
            if (marca > 0) {
              c = mezclar(c, paleta[4] || paleta[paleta.length - 1], marca * INTENSIDAD_VOLCANES);
            }
            break;
          }
          case 'hielo': {
            const h = muestraEsfera(u, v, tx.escala || 4, semilla, OCTAVAS_TERRENO) + relieve[i];
            c = rampa(paleta, clamp(h, 0, 1));
            if (tx.lineas) {
              // Grietas: líneas finas donde el ruido cruza un valor, como las de Europa.
              // Pocas octavas y un umbral fino dan curvas largas, no puntos.
              const grieta = Math.abs(muestraEsfera(u, v, (tx.escala || 4) * 1.2, semilla + 9, 2) - 0.5);
              if (grieta < 0.02) {
                c = mezclar(c, hexARgb(tx.lineas), 0.75 * (1 - grieta / 0.02));
              }
            }
            break;
          }
          case 'estrella': {
            // Color propio de la estrella si lo trae (ilustrativo, para distinguirlas); si no, el de su temperatura.
            const base = tx.color ? hexARgb(tx.color) : temperaturaARgb(astro.temperatura_superficial_k);
            c = pixelEstrella(u, v, base, tx, semilla);
            break;
          }
          default:
            c = [128, 128, 128];
        }

        salida[i * 4] = clamp(Math.round(c[0]), 0, 255);
        salida[i * 4 + 1] = clamp(Math.round(c[1]), 0, 255);
        salida[i * 4 + 2] = clamp(Math.round(c[2]), 0, 255);
        salida[i * 4 + 3] = 255;
      }
    }
    return salida;
  }

  const API = {
    crearRng: crearRng,
    semillaDe: semillaDe,
    ruido3: ruido3,
    fbm: fbm,
    muestraEsfera: muestraEsfera,
    hexARgb: hexARgb,
    rampa: rampa,
    temperaturaARgb: temperaturaARgb,
    generarTextura: generarTextura,
    formaCrater: formaCrater,
    perfilVolcan: perfilVolcan,
    estamparVolcanes: estamparVolcanes,
    DENSIDAD_VOLCANES: DENSIDAD_VOLCANES,
    INTENSIDAD_VOLCANES: INTENSIDAD_VOLCANES,
    valorCrater: valorCrater,
    estamparCrateres: estamparCrateres,
    DENSIDAD_CRATERES: DENSIDAD_CRATERES,
    TOPE_INCLINACION: TOPE_INCLINACION,
    generarRelieve: generarRelieve,
    normalesDeAltura: normalesDeAltura,
    generarNormales: generarNormales,
    generarCapaNubes: generarCapaNubes,
    generarAnillo: generarAnillo
  };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    raiz.AstrosTexturas = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
