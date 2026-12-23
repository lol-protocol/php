/*
 * SoundFont: Moduladores: fuentes, curvas y su aplicación a los generadores.
 *
 * Navegador y Node. sf2.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { G, N_GEN } = enNode ? require('./sf2-generadores.js') : raiz.Sf2Generadores;
  const { acotar } = enNode ? require('./utilidades.js') : raiz.Utilidades;

  function claveMod(m) {
    return m.src + ':' + m.dest + ':' + m.amtSrc + ':' + m.trans;
  }

  /** Los moduladores del instrumento: los de la zona reemplazan a los globales idénticos. */
  function mezclarMods(global, local) {
    const mapa = new Map();
    for (const m of global || []) mapa.set(claveMod(m), m);
    for (const m of local || []) mapa.set(claveMod(m), m);
    return Array.from(mapa.values());
  }

  // Curva cóncava de la norma (la de la velocidad: da (v/127)^2 en amplitud).
  function concava(x) {
    if (x <= 0) return 0;
    if (x >= 1) return 1;
    return Math.min(1, -(40 / 96) * Math.log10(1 - x));
  }

  function convexa(x) {
    return 1 - concava(1 - x);
  }

  function curva(tipo, x) {
    switch (tipo) {
      case 1: return concava(x);
      case 2: return convexa(x);
      case 3: return x >= 0.5 ? 1 : 0;
      default: return x;
    }
  }

  // Los controles MIDI en reposo, que es como están cuando la aplicación toca: la aplicación no genera
  // controladores, pero los moduladores del archivo que los usan se evalúan con estos valores en vez
  // de ignorarse. cc: valor (0..127) de cada controlador continuo; rueda: la rueda de tono
  // (0..16383, 8192 es el centro); presion: la presión del canal y de la tecla (0..127);
  // (el paneo, CC10, está en 63,5: el centro exacto, no el 64 de MIDI, que queda 0,8 % a la derecha);
  // sensibilidad: el rango de la rueda en semitonos (2 por omisión, como en GM).
  const CONTROLES_EN_REPOSO = { cc: { 1: 0, 7: 100, 10: 63.5, 11: 127, 91: 40, 93: 0 }, rueda: 8192, presion: 0, sensibilidad: 2 };

  /** Los controles de quien llama, completados con los de reposo. */
  function controlesCon(c) {
    if (!c) return CONTROLES_EN_REPOSO;
    return {
      cc: Object.assign({}, CONTROLES_EN_REPOSO.cc, c.cc),
      rueda: Number.isFinite(c.rueda) ? acotar(c.rueda, 0, 16383) : CONTROLES_EN_REPOSO.rueda,
      presion: Number.isFinite(c.presion) ? acotar(c.presion, 0, 127) : CONTROLES_EN_REPOSO.presion,
      sensibilidad: Number.isFinite(c.sensibilidad) ? acotar(c.sensibilidad, 0, 127) : CONTROLES_EN_REPOSO.sensibilidad,
    };
  }

  /**
   * Valor (de 0 a 1 antes de la curva, de -1 a 1 después si es bipolar) de una fuente de modulador
   * para una nota, o null si la fuente no existe en la norma o es la de otro modulador (índice 127,
   * que resuelve aplicarMods). Los controles son los de reposo si no se pasan.
   */
  function valorFuente(src, nota, vel, controles) {
    const idx = src & 127;
    const cc = (src & 128) !== 0;
    const negativa = ((src >> 8) & 1) === 1;
    const bipolar = ((src >> 9) & 1) === 1;
    const tipo = (src >> 10) & 63;
    const c = controles || CONTROLES_EN_REPOSO;
    let x;
    if (cc) {
      const v = c.cc[idx];
      x = (v === undefined ? 0 : acotar(Number(v) || 0, 0, 127)) / 127;
    } else if (idx === 0) x = 1; // sin controlador: vale 1
    else if (idx === 2) x = vel / 127;
    else if (idx === 3) x = nota / 127;
    else if (idx === 10 || idx === 13) x = c.presion / 127; // presión de la tecla y del canal
    else if (idx === 14) x = c.rueda / 16383;
    else if (idx === 16) x = c.sensibilidad / 127;
    else return null;
    if (negativa) x = 1 - x;
    if (bipolar) {
      const t = 2 * x - 1;
      return (t < 0 ? -1 : 1) * curva(tipo, Math.abs(t));
    }
    return curva(tipo, x);
  }

  // Los moduladores por defecto de la norma (8.4) que valen cero con los controles en reposo y
  // que la aplicación puede mover si quien la use pasa controles: la rueda de modulación y la
  // presión (vibrato), el paneo (CC10) y la expresión (CC11). Quedan fuera el volumen (CC7), la
  // reverberación (CC91) y el coro (CC93), que ya tienen su control en la mezcla, y la rueda de tono,
  // que cambiaría la afinación fuera de lo que deja acotada la zona.
  const MODS_POR_OMISION = [
    { src: 0x0081, dest: G.vibLfoToPitch, cant: 50, amtSrc: 0, trans: 0 },
    { src: 0x000d, dest: G.vibLfoToPitch, cant: 50, amtSrc: 0, trans: 0 },
    { src: 0x028a, dest: G.pan, cant: 1000, amtSrc: 0, trans: 0 },
    { src: 0x058b, dest: G.initialAttenuation, cant: 960, amtSrc: 0, trans: 0 },
  ];

  function repiteMod(mods, d) {
    return mods.some(function (m) { return m.src === d.src && m.dest === d.dest && m.amtSrc === d.amtSrc; });
  }

  /**
   * Suma a los generadores lo que valen los moduladores. Un modulador que apunta a otro (su destino
   * lleva el bit 15 y el índice del modulador) le da su salida como fuente (la fuente 127 del
   * destino); los ciclos y las cadenas largas se cortan.
   */
  function aplicarMods(g, mods, nota, vel, controles) {
    const memo = new Map();
    const salida = function (m, prof) {
      if (memo.has(m)) return memo.get(m);
      if (prof > 8) return 0;
      memo.set(m, 0); // si hay un ciclo, la segunda vuelta ve 0
      const fuente = function (src) {
        if (!(src & 128) && (src & 127) === 127) {
          // la salida de los moduladores que apuntan a este
          let suma = 0;
          for (const o of mods) if (o.destMod === m) suma += salida(o, prof + 1);
          return suma;
        }
        return valorFuente(src, nota, vel, controles);
      };
      const sv = fuente(m.src);
      const a = m.amtSrc === 0 ? 1 : fuente(m.amtSrc);
      let v = sv === null || a === null ? 0 : m.cant * sv * a;
      if (m.trans === 2) v = Math.abs(v);
      memo.set(m, Number.isFinite(v) ? v : 0);
      return memo.get(m);
    };
    for (const m of mods) {
      if (m.dest & 0x8000 || m.dest >= N_GEN) continue; // los enlazados a otro modulador no tocan los generadores
      g[m.dest] += salida(m, 0);
    }
  }

  function sobreescribeVelocidad(mods, dest) {
    return mods.some(function (m) {
      return m.dest === dest && (m.src & 0x80ff) === 2;
    });
  }

  const API = {
    valorFuente: valorFuente,
    CONTROLES_EN_REPOSO: CONTROLES_EN_REPOSO,
    concava: concava,
    convexa: convexa,
    mezclarMods: mezclarMods,
    controlesCon: controlesCon,
    MODS_POR_OMISION: MODS_POR_OMISION,
    repiteMod: repiteMod,
    aplicarMods: aplicarMods,
    sobreescribeVelocidad: sobreescribeVelocidad,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.Sf2Moduladores = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
