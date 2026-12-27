/*
 * SoundFont: Consulta: qué zonas tocar para un banco, programa, nota y velocidad.
 *
 * Navegador y Node. sf2.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { G, MUESTRA_DERECHA, MUESTRA_IZQUIERDA, MUESTRA_OGG } = enNode ? require('./sf2-generadores.js') : raiz.Sf2Generadores;
  const { concava, controlesCon, MODS_POR_OMISION, repiteMod, aplicarMods, sobreescribeVelocidad } = enNode ? require('./sf2-moduladores.js') : raiz.Sf2Moduladores;
  const { acotar } = enNode ? require('./comun.js') : raiz.Comun;

  function buscarPreset(sf, banco, programa) {
    return sf.presets.get(banco + ':' + programa) || (banco === 128 ? sf.presets.get('128:0') : null) || sf.presets.get('0:' + programa) || sf.presets.get('0:0') || sf.presets.values().next().value || null;
  }

  // Los tiempos de la norma van de -12000 a 8000 cents (de nada a unos 100 s): un archivo dañado puede
  // traer valores absurdos (2^27 segundos de ataque) y hay que acotarlos.
  function seg(tc) {
    return tc <= -12000 ? 0 : Math.pow(2, Math.min(tc, 8000) / 1200);
  }

  function hzLfo(cents) {
    return 8.176 * Math.pow(2, acotar(cents, -16000, 4500) / 1200);
  }

  /** Lo que un par de generadores mueve una dirección: el fino en muestras y el grueso en bloques de 32768. */
  function desplazamiento(g, direccion) {
    return g[G[direccion + 'Offset']] + 32768 * g[G[direccion + 'CoarseOffset']];
  }

  /** Un generador que se corre con la tecla: base + (60 - tecla) * lo que la nota lo desplaza por tecla. */
  function conTecla(g, base, porTecla, tecla) {
    return g[G[base]] + (60 - tecla) * g[G[porTecla]];
  }

  // Valores dentro de lo que la norma permite (un archivo dañado puede traer cualquier cosa, y una
  // afinación de -2^15 semitonos da una razón de reproducción de 0 y una duración infinita).
  const LIMITES = [
    ['coarseTune', -120, 120], ['fineTune', -99, 99], ['scaleTuning', 0, 1200],
    ['initialAttenuation', 0, 1440], ['initialFilterFc', 1500, 13500], ['initialFilterQ', 0, 960], ['pan', -500, 500],
    ['modLfoToPitch', -12000, 12000], ['vibLfoToPitch', -12000, 12000], ['modEnvToPitch', -12000, 12000],
    ['modLfoToFilterFc', -12000, 12000], ['modEnvToFilterFc', -12000, 12000], ['modLfoToVolume', -960, 960],
  ];

  /** Los generadores de una región con todos los moduladores aplicados y dentro de lo permitido. */
  function generadoresResueltos(r, nota, vel, ctl) {
    const g = Float64Array.from(r.gens);
    aplicarMods(g, r.mods, nota, vel, ctl);
    aplicarMods(g, r.modsPreset, nota, vel, ctl);
    // los moduladores por defecto de la norma, salvo que el archivo traiga el suyo igual
    aplicarMods(g, MODS_POR_OMISION.filter(function (d) { return !repiteMod(r.mods, d) && !repiteMod(r.modsPreset, d); }), nota, vel, ctl);
    // moduladores por defecto de la velocidad, salvo que el archivo traiga el suyo
    if (!sobreescribeVelocidad(r.mods, G.initialAttenuation) && !sobreescribeVelocidad(r.modsPreset, G.initialAttenuation)) {
      g[G.initialAttenuation] += 960 * concava(1 - vel / 127);
    }
    if (!sobreescribeVelocidad(r.mods, G.initialFilterFc) && !sobreescribeVelocidad(r.modsPreset, G.initialFilterFc)) {
      g[G.initialFilterFc] -= 2400 * (1 - vel / 127);
    }
    for (const [clave, lo, hi] of LIMITES) g[G[clave]] = acotar(g[G[clave]], lo, hi);
    return g;
  }

  /** El paneo de la región: las muestras enlazadas van cada una a su lado si la zona no dice otra cosa. */
  function paneo(g, m) {
    const pan = g[G.pan];
    if (pan === 0 && (m.tipo & MUESTRA_IZQUIERDA)) return -500;
    if (pan === 0 && (m.tipo & MUESTRA_DERECHA)) return 500;
    return pan;
  }

  /** La envolvente de modulación (afinación y filtro), o null si la zona no mueve ninguno de los dos. */
  function envolventeDeModulacion(g, tecla) {
    const centsPitch = g[G.modEnvToPitch];
    const centsFiltro = g[G.modEnvToFilterFc];
    if (!centsPitch && !centsFiltro) return null;
    return {
      retardo: seg(g[G.delayModEnv]),
      ataque: seg(g[G.attackModEnv]),
      sostenido: seg(conTecla(g, 'holdModEnv', 'keynumToModEnvHold', tecla)),
      decaimiento: seg(conTecla(g, 'decayModEnv', 'keynumToModEnvDecay', tecla)),
      sustain: 1 - acotar(g[G.sustainModEnv], 0, 1000) / 1000,
      liberacion: Math.max(0.01, seg(g[G.releaseModEnv])),
      centsPitch: centsPitch,
      centsFiltro: centsFiltro,
    };
  }

  /** El LFO de modulación (afinación, filtro y volumen), o null si la zona no mueve ninguno. */
  function lfoDeModulacion(g) {
    const mod = { centsPitch: g[G.modLfoToPitch], centsFiltro: g[G.modLfoToFilterFc], cbVolumen: g[G.modLfoToVolume] };
    if (!mod.centsPitch && !mod.centsFiltro && !mod.cbVolumen) return null;
    return Object.assign({ retardo: seg(g[G.delayModLFO]), frecuencia: hzLfo(g[G.freqModLFO]) }, mod);
  }

  /** Los puntos de la muestra: SoundFont 3 trae inicio y fin en bytes del bloque (no se desplazan). */
  function puntosDeMuestra(g, m, comprimida) {
    return {
      inicio: comprimida ? 0 : m.inicio + desplazamiento(g, 'startAddrs'),
      fin: comprimida ? 0 : m.fin + desplazamiento(g, 'endAddrs'),
      loopIni: m.loopIni + desplazamiento(g, 'startloopAddrs'),
      loopFin: m.loopFin + desplazamiento(g, 'endloopAddrs'),
    };
  }

  /** La región lista para el sintetizador: la muestra, su afinación, sus envolventes y sus LFO. */
  function regionLista(r, m, g, nota) {
    const comprimida = (m.tipo & MUESTRA_OGG) !== 0;
    const raizNota = g[G.overridingRootKey] >= 0 ? g[G.overridingRootKey] : m.tono === 255 ? 60 : m.tono;
    const tecla = g[G.keynum] >= 0 ? g[G.keynum] : nota;
    const cents = acotar((tecla - raizNota) * g[G.scaleTuning] + g[G.coarseTune] * 100 + g[G.fineTune] + m.correccion, -14400, 14400);
    const sustainCb = acotar(g[G.sustainVolEnv], 0, 1440);
    const vibCents = g[G.vibLfoToPitch];
    return Object.assign({
      muestra: r.muestra,
      comprimida: comprimida,
      frecuencia: m.frecuencia,
    }, puntosDeMuestra(g, m, comprimida), {
      bucle: g[G.sampleModes] & 3, // 0 sin bucle, 1 continuo, 3 hasta soltar
      relacion: Math.pow(2, cents / 1200), // playbackRate sobre la muestra a su propia frecuencia
      semitonos: cents / 100,
      ganancia: Math.pow(10, -Math.max(0, g[G.initialAttenuation]) / 200),
      pan: acotar(paneo(g, m) / 500, -1, 1),
      env: {
        retardo: seg(g[G.delayVolEnv]),
        ataque: seg(g[G.attackVolEnv]),
        sostenido: seg(conTecla(g, 'holdVolEnv', 'keynumToVolEnvHold', tecla)),
        decaimiento: seg(conTecla(g, 'decayVolEnv', 'keynumToVolEnvDecay', tecla)),
        sustain: Math.pow(10, -sustainCb / 200),
        liberacion: Math.max(0.01, seg(g[G.releaseVolEnv])),
      },
      filtroHz: g[G.initialFilterFc] >= 13500 ? null : 8.176 * Math.pow(2, Math.max(1500, g[G.initialFilterFc]) / 1200),
      filtroQ: Math.max(0, g[G.initialFilterQ]) / 10, // en dB
      // vibrato: LFO de afinación (cents de pico a cada lado)
      vibrato: vibCents ? { retardo: seg(g[G.delayVibLFO]), frecuencia: hzLfo(g[G.freqVibLFO]), cents: vibCents } : null,
      lfoMod: lfoDeModulacion(g),
      envMod: envolventeDeModulacion(g, tecla),
      reverb: acotar(g[G.reverbEffectsSend], 0, 1000) / 1000,
      claseExclusiva: g[G.exclusiveClass],
    });
  }

  /**
   * Las regiones que suenan para una nota, ya con todos sus parámetros resueltos.
   * percusion = true usa el banco 128 (la batería GM).
   */
  function regiones(sf, programa, nota, vel, percusion, controles) {
    const ctl = controlesCon(controles);
    const p = buscarPreset(sf, percusion ? 128 : 0, percusion ? 0 : programa);
    if (!p) return [];
    const out = [];
    for (const r of p.regiones) {
      if (nota < r.teclas[0] || nota > r.teclas[1] || vel < r.vel[0] || vel > r.vel[1]) continue;
      out.push(regionLista(r, sf.muestras[r.muestra], generadoresResueltos(r, nota, vel, ctl), nota));
    }
    return out;
  }

  const API = {
    regiones: regiones,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.Sf2Regiones = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
