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
  const RUIDO = esNode ? require('./texturas/ruido.js') : raiz.AstrosTexturasRuido;
  const { crearRng, semillaDe, ruido3, fbm, muestraEsfera, hexARgb, rampa, temperaturaARgb } = RUIDO;
  const FORMAS = esNode ? require('./texturas/formas.js') : raiz.AstrosTexturasFormas;
  const { formaCrater, valorCrater, DENSIDAD_CRATERES, estamparCrateres, DENSIDAD_VOLCANES, INTENSIDAD_VOLCANES, perfilVolcan, estamparVolcanes } = FORMAS;
  const RELIEVE = esNode ? require('./texturas/relieve.js') : raiz.AstrosTexturasRelieve;
  const { generarRelieve, TOPE_INCLINACION, normalesDeAltura, generarNormales, generarCapaNubes, generarAnillo } = RELIEVE;
  const GENERAR = esNode ? require('./texturas/generar.js') : raiz.AstrosTexturasGenerar;
  const { generarTextura } = GENERAR;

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
