/* Aritmética de ángulos y polinomios que comparten el Sol, la Luna y los planetas. Funciones puras. */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica();
  } else {
    raiz.EfemeridesNucleo = raiz.EfemeridesNucleo || {};
    raiz.EfemeridesNucleo.matematicas = fabrica();
  }
}(typeof self !== 'undefined' ? self : this, function () {
  'use strict';

  /** Un ángulo en grados llevado al intervalo [0, 360). */
  function normalizarGrados(grados) {
    var resto = grados % 360;
    if (resto < 0) resto += 360;
    // Un negativo diminuto (-1e-15) suma 360 y se redondea a 360 exacto: fuera de [0, 360) y con «30°» de grado.
    return resto >= 360 ? 0 : resto;
  }

  /** Lo que hay que girar para ir de `desde` a `hasta` por el camino corto, en [-180, 180). */
  function giroCorto(desde, hasta) { return normalizarGrados(hasta - desde + 180) - 180; }

  /** Evalúa un polinomio por Horner; `coeficientes[i]` multiplica a t elevado a i. */
  function evaluarPolinomio(coeficientes, t) {
    var resultado = 0;
    for (var i = coeficientes.length - 1; i >= 0; i--) resultado = resultado * t + coeficientes[i];
    return resultado;
  }

  return { normalizarGrados: normalizarGrados, giroCorto: giroCorto, evaluarPolinomio: evaluarPolinomio };
}));
