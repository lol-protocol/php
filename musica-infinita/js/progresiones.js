/*
 * Progresiones de acordes, cadencias, modos de color y rango de la melodía.
 *
 * Solo datos. Los usa generador.js al componer cada sección y voces.js para acotar
 * las notas. Sin dependencias.
 */
(function (raiz) {
  'use strict';

  // Modos de color para las frases libres, según el modo de la canción de la que parte la sección.
  const MODOS_COLOR = { mayor: ['mixolidia', 'lidia'], menor: ['dorica', 'frigia'] };
  const ROTULO_MODO = { mayor: 'mayor', menor: 'menor', dorica: 'dórica', mixolidia: 'mixolidia', lidia: 'lidia', frigia: 'frigia' };

  // Progresiones de cada modo (raíz relativa a la tónica : tipo), con el acorde que lo hace sonar a ese modo.
  const PROGRESIONES_MODALES = {
    dorica: [['0:m', '5:M', '0:m', '7:m'], ['0:m', '5:M', '10:M', '0:m'], ['0:m', '2:m', '5:M', '0:m']],
    mixolidia: [['0:M', '10:M', '5:M', '0:M'], ['0:M', '10:M', '5:M', '7:m'], ['0:M', '5:M', '10:M', '0:M']],
    lidia: [['0:M', '2:M', '0:M', '7:M'], ['0:M', '2:M', '9:m', '4:m'], ['0:M', '7:M', '2:M', '0:M']],
    frigia: [['0:m', '1:M', '0:m', '10:m'], ['0:m', '1:M', '3:M', '0:m'], ['0:m', '10:m', '1:M', '0:m']],
  };

  // Cadencias: los dos últimos acordes (autentica y plagal) o el último (semi), por modo.
  const CADENCIAS = {
    autentica: { mayor: ['7:M', '0:M'], menor: ['7:M', '0:m'], dorica: ['5:M', '0:m'], mixolidia: ['10:M', '0:M'], lidia: ['2:M', '0:M'], frigia: ['1:M', '0:m'] },
    plagal: { mayor: ['5:M', '0:M'], menor: ['5:m', '0:m'], dorica: ['5:M', '0:m'], mixolidia: ['5:M', '0:M'], lidia: ['2:M', '0:M'], frigia: ['5:m', '0:m'] },
    semi: { mayor: '7:M', menor: '7:M', dorica: '7:m', mixolidia: '7:m', lidia: '7:M', frigia: '1:M' },
  };

  // Progresiones por omisión si no hay acordes aprendidos (raíz relativa : tipo).
  const PROGRESIONES = {
    mayor: [['0:M', '7:M', '9:m', '5:M'], ['0:M', '5:M', '7:M', '0:M'], ['0:M', '9:m', '5:M', '7:M'], ['5:M', '7:M', '4:m', '9:m']],
    menor: [['0:m', '8:M', '3:M', '10:M'], ['0:m', '5:m', '7:M', '0:m'], ['0:m', '10:M', '8:M', '7:M']],
  };

  // Rango de la melodía en grados (0 = tónica de la octava 4).
  const GRADO_MIN = -4;
  const GRADO_MAX = 11;

  const API = {
    MODOS_COLOR: MODOS_COLOR,
    ROTULO_MODO: ROTULO_MODO,
    PROGRESIONES_MODALES: PROGRESIONES_MODALES,
    CADENCIAS: CADENCIAS,
    PROGRESIONES: PROGRESIONES,
    GRADO_MIN: GRADO_MIN,
    GRADO_MAX: GRADO_MAX,
  };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    raiz.Progresiones = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
