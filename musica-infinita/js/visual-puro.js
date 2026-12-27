/*
 * Lo que las visualizaciones calculan sin dibujar: los ajustes de la MilkDrop (con su
 * validación, su exportación e importación y cuáles van con cada estilo de música), el
 * sistema de partículas, la proyección 3D de la curva de Lissajous, las barras del espectro
 * con sus picos que caen y la posición de cada nota en la lluvia de notas.
 *
 * Funciones puras (navegador y Node): no tocan el canvas ni WebGL. visualizador.js las usa
 * para dibujar, y las pruebas las revisan sin navegador.
 *
 * El código vive en visual-puro-ajustes.js, visual-puro-particulas.js, visual-puro-notas.js,
 * visual-puro-forma3d.js y visual-puro-espectro.js; este archivo junta sus piezas y expone la
 * API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const vpAjustes = enNode ? require('./visual-puro-ajustes.js') : raiz.VisualPuroAjustes;
  const vpParticulas = enNode ? require('./visual-puro-particulas.js') : raiz.VisualPuroParticulas;
  const vpNotas = enNode ? require('./visual-puro-notas.js') : raiz.VisualPuroNotas;
  const vpForma3d = enNode ? require('./visual-puro-forma3d.js') : raiz.VisualPuroForma3d;
  const vpEspectro = enNode ? require('./visual-puro-espectro.js') : raiz.VisualPuroEspectro;

  const API = {
    LIMITES: vpAjustes.LIMITES,
    CLAVES_NUMERICAS: vpAjustes.CLAVES_NUMERICAS,
    FORMAS_ONDA: vpAjustes.FORMAS_ONDA,
    PRESETS: vpAjustes.PRESETS,
    ESTILO_PRESETS: vpAjustes.ESTILO_PRESETS,
    MATIZ_ESTILO: vpAjustes.MATIZ_ESTILO,
    validar: vpAjustes.validar,
    validarPropios: vpAjustes.validarPropios,
    mezclar: vpAjustes.mezclar,
    suavizarPreset: vpAjustes.suavizarPreset,
    paraEstilo: vpAjustes.paraEstilo,
    comoPropio: vpAjustes.comoPropio,
    sinPropio: vpAjustes.sinPropio,
    agregarPropio: vpAjustes.agregarPropio,
    serializar: vpAjustes.serializar,
    importar: vpAjustes.importar,
    crearParticulas: vpParticulas.crearParticulas,
    emitir: vpParticulas.emitir,
    pasoParticulas: vpParticulas.pasoParticulas,
    vivas: vpParticulas.vivas,
    vidaRelativa: vpParticulas.vidaRelativa,
    xDeNota: vpNotas.xDeNota,
    proyectar: vpForma3d.proyectar,
    curvaLissajous3d: vpForma3d.curvaLissajous3d,
    gananciaAuto: vpForma3d.gananciaAuto,
    barrasEspectro: vpEspectro.barrasEspectro,
    crearBarras: vpEspectro.crearBarras,
    actualizarBarras: vpEspectro.actualizarBarras,
    rectNota: vpNotas.rectNota,
    matizDeEstilo: vpNotas.matizDeEstilo,
    difMatiz: vpNotas.difMatiz,
    crearTunel: vpForma3d.crearTunel,
    pasoTunel: vpForma3d.pasoTunel,
    anilloTunel: vpForma3d.anilloTunel,
    colorCascada: vpEspectro.colorCascada,
    suavizarBarras: vpEspectro.suavizarBarras,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.VisualPuro = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
