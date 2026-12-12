/*
 * Estilos musicales del compositor: instrumentos, patrones, tempo y color de cada uno.
 *
 * Son solo datos (ninguna función). Los usa generador.js para armar cada sección y
 * visualizador.js para dar a cada estilo su color. Sin dependencias.
 */
(function (raiz) {
  'use strict';

  // Programas General MIDI: el sintetizador interno los agrupa por familia, y con una
  // SoundFont suena el instrumento real.
  const ESTILOS = {
    ambiente: {
      nombre: 'Ambiente',
      melodia: [73, 11, 0, 52, 89],
      acordes: [{ programa: 89, patron: 'sostenido' }, { programa: 88, patron: 'sostenido' }, { programa: 95, patron: 'sostenido' }],
      bajo: [{ programa: 38, patron: 'redonda' }, { programa: 39, patron: 'redonda' }],
      arpegio: [{ programa: 8, patron: 'lento' }, { programa: 11, patron: 'lento' }, null],
      bateria: null,
      contra: [52, 71],
      contraProb: 0.3,
      tempo: 0.82,
      septimas: 0.6,
    },
    pop: {
      nombre: 'Pop',
      melodia: [0, 4, 80, 25, 73],
      acordes: [{ programa: 4, patron: 'contratiempo' }, { programa: 0, patron: 'pulsos' }, { programa: 48, patron: 'sostenido' }],
      bajo: [{ programa: 33, patron: 'raiz-quinta' }, { programa: 38, patron: 'corcheas' }],
      arpegio: [null, { programa: 25, patron: 'corcheas' }],
      bateria: 'pop',
      contra: [48, 56],
      contraProb: 0.5,
      tempo: 1.05,
      septimas: 0.2,
    },
    orquestal: {
      nombre: 'Orquestal',
      melodia: [40, 73, 68, 71, 56],
      acordes: [{ programa: 48, patron: 'sostenido' }, { programa: 49, patron: 'sostenido' }],
      bajo: [{ programa: 43, patron: 'blancas' }, { programa: 42, patron: 'blancas' }],
      arpegio: [{ programa: 46, patron: 'arpa' }, { programa: 45, patron: 'pulsos-arpegio' }, null],
      bateria: null,
      contra: [71, 68, 42],
      contraProb: 0.85,
      tempo: 0.92,
      septimas: 0.1,
    },
    chip: {
      nombre: 'Chiptune',
      melodia: [80, 81],
      acordes: [{ programa: 80, patron: 'arpegio-rapido' }],
      bajo: [{ programa: 38, patron: 'corcheas' }],
      arpegio: [null],
      bateria: 'chip',
      contra: [80],
      contraProb: 0.3,
      tempo: 1.15,
      septimas: 0,
    },
    lofi: {
      nombre: 'Lo-fi',
      melodia: [4, 11, 0, 26],
      acordes: [{ programa: 4, patron: 'perezoso' }, { programa: 0, patron: 'perezoso' }],
      bajo: [{ programa: 33, patron: 'raiz-quinta' }],
      arpegio: [null, { programa: 11, patron: 'lento' }],
      bateria: 'lofi',
      contra: [11],
      contraProb: 0.4,
      tempo: 0.8,
      septimas: 0.9,
      swing: 0.55,
    },
    bossa: {
      nombre: 'Bossa nova',
      melodia: [24, 73, 11, 26],
      acordes: [{ programa: 24, patron: 'bossa' }, { programa: 26, patron: 'bossa' }],
      bajo: [{ programa: 32, patron: 'bossa' }],
      arpegio: [null, { programa: 11, patron: 'lento' }],
      bateria: 'bossa',
      contra: [73, 11],
      contraProb: 0.4,
      tempo: 0.92,
      septimas: 0.75,
    },
    blues: {
      nombre: 'Blues',
      melodia: [22, 27, 65, 56],
      acordes: [{ programa: 16, patron: 'contratiempo' }, { programa: 27, patron: 'contratiempo' }],
      bajo: [{ programa: 33, patron: 'boogie' }, { programa: 32, patron: 'boogie' }],
      arpegio: [null],
      bateria: 'blues',
      contra: [22, 65],
      contraProb: 0.35,
      tempo: 0.88,
      septimas: 0.9,
      dominante7: true,
      swing: 1,
    },
    rock: {
      nombre: 'Rock',
      melodia: [29, 30, 27, 18],
      acordes: [{ programa: 29, patron: 'corcheas-acordes' }, { programa: 30, patron: 'corcheas-acordes' }, { programa: 18, patron: 'sostenido' }],
      bajo: [{ programa: 34, patron: 'corcheas' }],
      arpegio: [null],
      bateria: 'rock',
      contra: [29, 18],
      contraProb: 0.3,
      tempo: 1.1,
      septimas: 0.05,
    },
    barroco: {
      nombre: 'Barroco',
      melodia: [6, 19, 40, 73],
      acordes: [{ programa: 19, patron: 'sostenido' }, { programa: 48, patron: 'sostenido' }],
      bajo: [{ programa: 42, patron: 'caminante' }, { programa: 43, patron: 'blancas' }],
      arpegio: [{ programa: 6, patron: 'alberti' }, { programa: 6, patron: 'arpa' }],
      bateria: null,
      contra: [40, 73, 6],
      contraProb: 0.9,
      tempo: 1,
      septimas: 0.1,
    },
    tango: {
      nombre: 'Tango',
      melodia: [23, 40, 21, 0],
      acordes: [{ programa: 21, patron: 'marcato' }, { programa: 48, patron: 'marcato' }],
      bajo: [{ programa: 32, patron: 'marcato' }, { programa: 43, patron: 'marcato' }],
      arpegio: [null, { programa: 0, patron: 'pulsos-arpegio' }],
      bateria: 'tango',
      contra: [40, 23],
      contraProb: 0.6,
      tempo: 1,
      septimas: 0.3,
    },
    jazz: {
      nombre: 'Jazz',
      melodia: [66, 56, 11, 0],
      acordes: [{ programa: 0, patron: 'charleston' }, { programa: 4, patron: 'charleston' }],
      bajo: [{ programa: 32, patron: 'caminante' }],
      arpegio: [null, { programa: 11, patron: 'lento' }],
      bateria: 'jazz',
      contra: [56, 66],
      contraProb: 0.4,
      tempo: 0.9,
      septimas: 0.95,
      swing: 0.85,
    },
    cajita: {
      nombre: 'Cajita de música',
      melodia: [10, 8, 9],
      acordes: [{ programa: 89, patron: 'sostenido' }],
      bajo: [{ programa: 10, patron: 'redonda-alta' }],
      arpegio: [{ programa: 10, patron: 'lento' }, { programa: 46, patron: 'arpa' }],
      bateria: null,
      contra: [9],
      contraProb: 0.5,
      tempo: 0.9,
      septimas: 0.15,
    },
  };

  const API = {
    ESTILOS: ESTILOS,
  };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    raiz.Estilos = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
