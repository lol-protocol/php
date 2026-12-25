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
  const COLOR = esNode ? require('./texturas/color.js') : raiz.AstrosTexturasColor;
  const FORMAS = esNode ? require('./texturas/formas.js') : raiz.AstrosTexturasFormas;
  const RELIEVE = esNode ? require('./texturas/relieve.js') : raiz.AstrosTexturasRelieve;
  const GENERAR = esNode ? require('./texturas/generar.js') : raiz.AstrosTexturasGenerar;

  const API = {
    crearRng: RUIDO.crearRng,
    semillaDe: RUIDO.semillaDe,
    ruido3: RUIDO.ruido3,
    fbm: RUIDO.fbm,
    muestraEsfera: RUIDO.muestraEsfera,
    hexARgb: COLOR.hexARgb,
    rampa: COLOR.rampa,
    temperaturaARgb: COLOR.temperaturaARgb,
    generarTextura: GENERAR.generarTextura,
    formaCrater: FORMAS.formaCrater,
    perfilVolcan: FORMAS.perfilVolcan,
    estamparVolcanes: FORMAS.estamparVolcanes,
    DENSIDAD_VOLCANES: FORMAS.DENSIDAD_VOLCANES,
    INTENSIDAD_VOLCANES: FORMAS.INTENSIDAD_VOLCANES,
    valorCrater: FORMAS.valorCrater,
    estamparCrateres: FORMAS.estamparCrateres,
    DENSIDAD_CRATERES: FORMAS.DENSIDAD_CRATERES,
    TOPE_INCLINACION: RELIEVE.TOPE_INCLINACION,
    generarRelieve: RELIEVE.generarRelieve,
    normalesDeAltura: RELIEVE.normalesDeAltura,
    generarNormales: RELIEVE.generarNormales,
    generarCapaNubes: RELIEVE.generarCapaNubes,
    generarAnillo: RELIEVE.generarAnillo
  };

  if (esNode) {
    module.exports = API;
  } else {
    raiz.AstrosTexturas = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
