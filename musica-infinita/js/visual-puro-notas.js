/*
 * Visualizaciones puras: posición y color de cada nota en la lluvia de notas.
 *
 * Navegador y Node. visual-puro.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { MATIZ_ESTILO } = enNode ? require('./visual-puro-ajustes.js') : raiz.VisualPuroAjustes;
  const { CANAL_BATERIA, acotar } = enNode ? require('./utilidades.js') : raiz.Utilidades;

  /** Posición horizontal (0..1) de una nota en la pantalla de partículas: grave a la izquierda. */
  function xDeNota(nota, notaMin, notaMax) {
    return acotar((nota - (notaMin == null ? 28 : notaMin)) / ((notaMax == null ? 96 : notaMax) - (notaMin == null ? 28 : notaMin)), 0, 1);
  }

  /**
   * Rectángulo de una nota en la lluvia de notas, o null si queda fuera de la pantalla.
   * La línea de «ahora» está al 78 % del ancho; a la derecha viene lo que va a sonar.
   * Las notas de batería no tienen altura propia: se reparten cerca del suelo.
   */
  function rectNota(n, ahora, W, H, o) {
    const op = Object.assign({ segundosPorAncho: 9, notaMin: 28, notaMax: 96, xAhora: 0.78 }, o);
    const px = W / op.segundosPorAncho;
    const xAhora = W * op.xAhora;
    const alto = H / (op.notaMax - op.notaMin);
    const x0 = xAhora + (n.t - ahora) * px;
    const x1 = x0 + Math.max(2, n.dur * px);
    if (x1 < 0 || x0 > W) return null;
    const y = n.canal === CANAL_BATERIA ? H - alto * 3 - ((n.nota * 37) % 11) * alto * 0.6 : H - (acotar(n.nota, op.notaMin, op.notaMax) - op.notaMin) * alto;
    const h = Math.max(3, alto * (n.canal === CANAL_BATERIA ? 0.5 : 0.85));
    const sonando = n.t <= ahora && n.t + n.dur >= ahora;
    return { x0: x0, x1: x1, y: y, h: h, sonando: sonando, alfa: sonando ? 1 : n.t > ahora ? 0.35 : 0.55 };
  }

  /** Matiz (0..360) hacia el que se mueve la paleta con un estilo (190 si no se conoce). */
  function matizDeEstilo(estilo) {
    return MATIZ_ESTILO[estilo] == null ? 190 : MATIZ_ESTILO[estilo];
  }

  /** Distancia más corta entre dos matices (0..360) con signo: cuánto sumar a `de` para llegar a `a`. */
  function difMatiz(de, a) {
    return ((((a - de) % 360) + 540) % 360) - 180;
  }

  const API = {
    xDeNota: xDeNota,
    rectNota: rectNota,
    matizDeEstilo: matizDeEstilo,
    difMatiz: difMatiz,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.VisualPuroNotas = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
