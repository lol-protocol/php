/*
 * Lo que comparten los demás módulos: las listas de valores permitidos (las mismas que comun.py y Mortalidad.php), el
 * error de entrada no válida y los valores por omisión.
 */
(function (M) {
  'use strict';

  var IDIOMAS = ['spa', 'eng', 'por', 'fra', 'ita', 'deu', 'lat', 'nld', 'swe', 'dan',
    'pol', 'rus', 'ukr', 'ces', 'ell', 'tur', 'ara', 'heb', 'zho', 'jpn'];
  var REGIONES = ['África', 'América', 'Asia', 'Europa', 'Oceanía'];
  var SEXOS = ['M', 'F', 'T'];
  var ORDEN_CONFIANZA = { alta: 0, media: 1, baja: 2 };

  function lanzar(mensaje) {
    throw new RangeError(mensaje);
  }

  function comprobarSexo(sexo) {
    if (SEXOS.indexOf(sexo) < 0) lanzar('sexo «' + sexo + '»: debe ser uno de ' + SEXOS.join(', '));
  }

  // `valor`, o `porDefecto` si no se pasó (undefined): los argumentos opcionales de las consultas.
  function porOmision(valor, porDefecto) {
    return valor === undefined ? porDefecto : valor;
  }

  // `valor` entre la mediana de `vecinos`, o null si hay menos de 4 con dato.
  function excesoSobreVecinos(valor, vecinos) {
    if (vecinos.length < 4) return null;
    vecinos = vecinos.slice().sort(function (x, y) { return x - y; });
    var mitad = Math.floor(vecinos.length / 2);
    var mediana = vecinos.length % 2 === 1 ? vecinos[mitad] : (vecinos[mitad - 1] + vecinos[mitad]) / 2;
    return valor / mediana;
  }

  // El valor de `clave` entre la mediana de los de las claves a ±`ventana` de ella (sin la propia). `valorDe(k)` da el
  // número de la clave `k` o undefined si no está en la serie; null si falta `clave` o hay menos de 4 vecinos con dato.
  function excesoEnVentana(valorDe, clave, ventana) {
    var valor = valorDe(clave);
    if (valor === undefined) return null;
    var vecinos = [];
    for (var k = clave - ventana; k <= clave + ventana; k++) {
      var v = valorDe(k);
      if (k !== clave && v !== undefined) vecinos.push(v);
    }
    return excesoSobreVecinos(valor, vecinos);
  }

  M.base = {
    IDIOMAS: IDIOMAS, REGIONES: REGIONES, SEXOS: SEXOS, ORDEN_CONFIANZA: ORDEN_CONFIANZA,
    lanzar: lanzar, comprobarSexo: comprobarSexo, porOmision: porOmision, excesoSobreVecinos: excesoSobreVecinos,
    excesoEnVentana: excesoEnVentana,
  };
})(typeof module === 'object' && module.exports ? require('./registro.js') : (globalThis.MortalidadModulos = globalThis.MortalidadModulos || {}));
