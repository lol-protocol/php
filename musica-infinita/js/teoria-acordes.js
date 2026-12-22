/*
 * Teoría musical: tipos de acorde, detección, notas y grados diatónicos, y nombres (cifrado y romano).
 *
 * Navegador y Node. teoria.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { NOMBRES, mod, escala } = enNode ? require('./teoria-escalas.js') : raiz.TeoriaEscalas;

  const TIPOS_ACORDE = {
    M: [0, 4, 7],
    m: [0, 3, 7],
    dim: [0, 3, 6],
    aug: [0, 4, 8],
    sus4: [0, 5, 7],
    '7': [0, 4, 7, 10],
    maj7: [0, 4, 7, 11],
    m7: [0, 3, 7, 10],
  };

  // Penalización leve a los acordes raros, para preferir M y m cuando empatan.
  const PESO_TIPO = { M: 1, m: 1, dim: 0.86, aug: 0.78, sus4: 0.8, '7': 0.9, maj7: 0.82, m7: 0.86 };

  /** Acorde que mejor explica un histograma de clases de altura: {raiz, tipo, puntaje}. */
  function detectarAcorde(h, bajo) {
    let total = 0;
    for (let i = 0; i < 12; i++) total += h[i];
    if (total <= 0) return null;
    let mejor = null;
    for (let r = 0; r < 12; r++) {
      for (const tipo in TIPOS_ACORDE) {
        const tpl = TIPOS_ACORDE[tipo];
        let dentro = 0;
        for (const iv of tpl) dentro += h[mod(r + iv, 12)];
        const fuera = total - dentro;
        let p = (dentro - 0.6 * fuera) / total;
        p *= PESO_TIPO[tipo];
        if (h[r] > 0) p += 0.08; // la raíz suena
        if (bajo != null && mod(bajo, 12) === r) p += 0.12; // y está en el bajo
        p -= 0.05 * (tpl.length - 3);
        if (!mejor || p > mejor.puntaje) mejor = { raiz: r, tipo: tipo, puntaje: p };
      }
    }
    return mejor;
  }

  function notasAcorde(raizPc, tipo) {
    return (TIPOS_ACORDE[tipo] || TIPOS_ACORDE.M).map(function (iv) {
      return mod(raizPc + iv, 12);
    });
  }

  /** Acorde diatónico sobre un grado (0..6) de la escala: tríada o cuatríada. */
  function acordeDiatonico(gradoEsc, modo, conSeptima) {
    const esc = escala(modo);
    const g = mod(gradoEsc, 7);
    const r = esc[g];
    const t = mod(esc[(g + 2) % 7] - r, 12);
    const q = mod(esc[(g + 4) % 7] - r, 12);
    let tipo = t === 4 ? (q === 8 ? 'aug' : 'M') : q === 6 ? 'dim' : 'm';
    if (conSeptima) {
      const s = mod(esc[(g + 6) % 7] - r, 12);
      if (tipo === 'M') tipo = s === 11 ? 'maj7' : '7';
      else if (tipo === 'm') tipo = 'm7';
    }
    return { raizRel: r, tipo: tipo };
  }

  const ROMANOS = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII'];

  function nombreAcorde(raizPc, tipo) {
    const n = NOMBRES[mod(raizPc, 12)];
    const suf = { M: '', m: 'm', dim: 'º', aug: '+', sus4: 'sus4', '7': '7', maj7: 'maj7', m7: 'm7' }[tipo];
    return n.charAt(0).toUpperCase() + n.slice(1) + (suf == null ? tipo : suf);
  }

  /**
   * Cifrado romano relativo a la tonalidad, sin depender de la escala: un acorde se guarda
   * por la distancia de su raíz a la tónica (0..11) y su tipo. Así una progresión de una
   * canción en la menor se puede tocar en re menor sin cambiar su color.
   */
  function romano(raizRel, tipo) {
    const mayor = [0, 2, 4, 5, 7, 9, 11];
    let i = mayor.indexOf(mod(raizRel, 12));
    let pre = '';
    if (i < 0) {
      i = mayor.indexOf(mod(raizRel + 1, 12));
      pre = '♭';
    }
    let r = ROMANOS[i];
    if (tipo === 'm' || tipo === 'm7' || tipo === 'dim') r = r.toLowerCase();
    const suf = { M: '', m: '', dim: 'º', aug: '+', sus4: 'sus4', '7': '7', maj7: 'maj7', m7: '7' }[tipo];
    return pre + r + (suf || '');
  }

  const API = {
    TIPOS_ACORDE: TIPOS_ACORDE,
    detectarAcorde: detectarAcorde,
    notasAcorde: notasAcorde,
    acordeDiatonico: acordeDiatonico,
    nombreAcorde: nombreAcorde,
    romano: romano,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.TeoriaAcordes = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
