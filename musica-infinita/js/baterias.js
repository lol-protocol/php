/*
 * Patrones de batería y sus ajustes de volumen, por juego de batería.
 *
 * Solo datos. Los lee generador.js al escribir los eventos de la voz de batería.
 * Sin dependencias.
 */
(function (raiz) {
  'use strict';

  // Patrones de batería: 16 pasos por compás de 4/4 (12 en compases de 3).
  const BATERIAS = {
    pop: {
      4: { 36: 'x.......x.x.....', 38: '....x.......x...', 42: 'x.x.x.x.x.x.x.x.', 46: '..............x.' },
      3: { 36: 'x...........', 38: '....x...x...', 42: 'x.x.x.x.x.x.' },
    },
    lofi: {
      4: { 36: 'x......x..x.....', 38: '....x.......x...', 42: 'x.x.x.x.x.x.x.xx' },
      3: { 36: 'x.....x.....', 38: '....x.......', 42: 'x.x.x.x.x.x.' },
    },
    chip: {
      4: { 36: 'x...x...x...x...', 38: '....x.......x...', 42: '..x...x...x...x.' },
      3: { 36: 'x...........', 38: '....x...x...', 42: '..x...x...x.' },
    },
    bossa: {
      4: { 36: 'x..x..x.x..x..x.', 37: 'x..x..x...x.x...', 42: 'x.x.x.x.x.x.x.x.' },
      3: { 36: 'x...........', 37: 'x..x..x.....', 42: 'x.x.x.x.x.x.' },
    },
    blues: {
      4: { 36: 'x.......x.......', 38: '....x.......x...', 42: 'x.x.x.x.x.x.x.x.' },
      3: { 36: 'x.....x.....', 38: '....x.......', 42: 'x.x.x.x.x.x.' },
    },
    rock: {
      4: { 36: 'x.......x.x.x...', 38: '....x.......x...', 42: 'x.x.x.x.x.x.x.x.', 46: '..............x.' },
      3: { 36: 'x.....x.....', 38: '....x...x...', 42: 'x.x.x.x.x.x.' },
    },
    tango: {
      4: { 36: 'x...x...x...x...', 37: '..x.....x.x.....', 42: '....x.......x...' },
      3: { 36: 'x...x...x...', 37: '..x.....x...', 42: '....x.......' },
    },
    jazz: {
      4: { 51: 'x..xx..xx..xx..x', 44: '....x.......x...', 36: 'x...x...x...x...' },
      3: { 51: 'x..xx..xx..x', 44: '....x.......', 36: 'x...x...x...' },
    },
  };
  const VEL_BATERIA = { 36: 100, 37: 66, 38: 88, 42: 58, 44: 52, 46: 64, 49: 96, 51: 62 };
  // lo bajito que toca cada juego de batería (1 = a todo volumen)
  const SUAVIDAD_BATERIA = { lofi: 0.7, bossa: 0.7, jazz: 0.6, tango: 0.85 };

  const API = {
    BATERIAS: BATERIAS,
    VEL_BATERIA: VEL_BATERIA,
    SUAVIDAD_BATERIA: SUAVIDAD_BATERIA,
  };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    raiz.Baterias = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
