/*
 * SoundFont: Consulta: qué zonas tocar para un banco, programa, nota y velocidad.
 *
 * Navegador y Node. sf2.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { G, MUESTRA_DERECHA, MUESTRA_IZQUIERDA, MUESTRA_OGG } = enNode ? require('./sf2-generadores.js') : raiz.Sf2Generadores;
  const { acotar } = enNode ? require('./sf2-bytes.js') : raiz.Sf2Bytes;
  const { concava, controlesCon, MODS_POR_OMISION, repiteMod, aplicarMods, sobreescribeVelocidad } = enNode ? require('./sf2-moduladores.js') : raiz.Sf2Moduladores;

  function buscarPreset(sf, banco, programa) {
    return sf.presets.get(banco + ':' + programa) || (banco === 128 ? sf.presets.get('128:0') : null) || sf.presets.get('0:' + programa) || sf.presets.get('0:0') || sf.presets.values().next().value || null;
  }

  // Los tiempos de la norma van de -12000 a 8000 cents (de nada a unos 100 s): un archivo dañado puede
  // traer valores absurdos (2^27 segundos de ataque) y hay que acotarlos.
  function seg(tc) {
    return tc <= -12000 ? 0 : Math.pow(2, Math.min(tc, 8000) / 1200);
  }

  function hzLfo(cents) {
    return 8.176 * Math.pow(2, Math.max(-16000, Math.min(4500, cents)) / 1200);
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
      const m = sf.muestras[r.muestra];
      // generadores con los moduladores aplicados (en coma flotante)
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
      // valores dentro de lo que la norma permite (un archivo dañado puede traer cualquier cosa, y una
      // afinación de -2^15 semitonos da una razón de reproducción de 0 y una duración infinita)
      g[G.coarseTune] = acotar(g[G.coarseTune], -120, 120);
      g[G.fineTune] = acotar(g[G.fineTune], -99, 99);
      g[G.scaleTuning] = acotar(g[G.scaleTuning], 0, 1200);
      g[G.initialAttenuation] = acotar(g[G.initialAttenuation], 0, 1440);
      g[G.initialFilterFc] = acotar(g[G.initialFilterFc], 1500, 13500);
      g[G.initialFilterQ] = acotar(g[G.initialFilterQ], 0, 960);
      g[G.pan] = acotar(g[G.pan], -500, 500);
      for (const op of [G.modLfoToPitch, G.vibLfoToPitch, G.modEnvToPitch, G.modLfoToFilterFc, G.modEnvToFilterFc]) g[op] = acotar(g[op], -12000, 12000);
      g[G.modLfoToVolume] = acotar(g[G.modLfoToVolume], -960, 960);
      const comprimida = (m.tipo & MUESTRA_OGG) !== 0;
      const raizNota = g[G.overridingRootKey] >= 0 ? g[G.overridingRootKey] : m.tono === 255 ? 60 : m.tono;
      let inicio;
      let fin;
      let loopIni;
      let loopFin;
      if (comprimida) {
        // SoundFont 3: inicio y fin son bytes del bloque; los bucles, muestras desde el inicio
        // de la propia muestra ya decodificada.
        inicio = 0;
        fin = 0;
        loopIni = m.loopIni + g[G.startloopAddrsOffset] + 32768 * g[G.startloopAddrsCoarseOffset];
        loopFin = m.loopFin + g[G.endloopAddrsOffset] + 32768 * g[G.endloopAddrsCoarseOffset];
      } else {
        inicio = m.inicio + g[G.startAddrsOffset] + 32768 * g[G.startAddrsCoarseOffset];
        fin = m.fin + g[G.endAddrsOffset] + 32768 * g[G.endAddrsCoarseOffset];
        loopIni = m.loopIni + g[G.startloopAddrsOffset] + 32768 * g[G.startloopAddrsCoarseOffset];
        loopFin = m.loopFin + g[G.endloopAddrsOffset] + 32768 * g[G.endloopAddrsCoarseOffset];
      }
      const teclaEfectiva = g[G.keynum] >= 0 ? g[G.keynum] : nota;
      const cents = acotar((teclaEfectiva - raizNota) * g[G.scaleTuning] + g[G.coarseTune] * 100 + g[G.fineTune] + m.correccion, -14400, 14400);
      const decaimiento = g[G.decayVolEnv] + (60 - teclaEfectiva) * g[G.keynumToVolEnvDecay];
      const sostenido = g[G.holdVolEnv] + (60 - teclaEfectiva) * g[G.keynumToVolEnvHold];
      const sustainCb = Math.max(0, Math.min(1440, g[G.sustainVolEnv]));
      // muestras enlazadas: la izquierda a la izquierda y la derecha a la derecha, si la zona no dice otra cosa
      let pan = g[G.pan];
      if (pan === 0 && (m.tipo & MUESTRA_IZQUIERDA)) pan = -500;
      else if (pan === 0 && (m.tipo & MUESTRA_DERECHA)) pan = 500;

      const vibCents = g[G.vibLfoToPitch];
      const modLfo = { centsPitch: g[G.modLfoToPitch], centsFiltro: g[G.modLfoToFilterFc], cbVolumen: g[G.modLfoToVolume] };
      const modEnvPitch = g[G.modEnvToPitch];
      const modEnvFiltro = g[G.modEnvToFilterFc];
      const sustainMod = Math.max(0, Math.min(1000, g[G.sustainModEnv]));

      out.push({
        muestra: r.muestra,
        comprimida: comprimida,
        frecuencia: m.frecuencia,
        inicio: inicio,
        fin: fin,
        loopIni: loopIni,
        loopFin: loopFin,
        bucle: g[G.sampleModes] & 3, // 0 sin bucle, 1 continuo, 3 hasta soltar
        relacion: Math.pow(2, cents / 1200), // playbackRate sobre la muestra a su propia frecuencia
        semitonos: cents / 100,
        ganancia: Math.pow(10, -Math.max(0, g[G.initialAttenuation]) / 200),
        pan: Math.max(-1, Math.min(1, pan / 500)),
        env: {
          retardo: seg(g[G.delayVolEnv]),
          ataque: seg(g[G.attackVolEnv]),
          sostenido: seg(sostenido),
          decaimiento: seg(decaimiento),
          sustain: Math.pow(10, -sustainCb / 200),
          liberacion: Math.max(0.01, seg(g[G.releaseVolEnv])),
        },
        filtroHz: g[G.initialFilterFc] >= 13500 ? null : 8.176 * Math.pow(2, Math.max(1500, g[G.initialFilterFc]) / 1200),
        filtroQ: Math.max(0, g[G.initialFilterQ]) / 10, // en dB
        // vibrato: LFO de afinación (cents de pico a cada lado)
        vibrato: vibCents ? { retardo: seg(g[G.delayVibLFO]), frecuencia: hzLfo(g[G.freqVibLFO]), cents: vibCents } : null,
        // LFO de modulación: afinación, filtro y volumen
        lfoMod: modLfo.centsPitch || modLfo.centsFiltro || modLfo.cbVolumen ? Object.assign({ retardo: seg(g[G.delayModLFO]), frecuencia: hzLfo(g[G.freqModLFO]) }, modLfo) : null,
        // envolvente de modulación: afinación y filtro
        envMod: modEnvPitch || modEnvFiltro
          ? {
            retardo: seg(g[G.delayModEnv]),
            ataque: seg(g[G.attackModEnv]),
            sostenido: seg(g[G.holdModEnv] + (60 - teclaEfectiva) * g[G.keynumToModEnvHold]),
            decaimiento: seg(g[G.decayModEnv] + (60 - teclaEfectiva) * g[G.keynumToModEnvDecay]),
            sustain: 1 - sustainMod / 1000,
            liberacion: Math.max(0.01, seg(g[G.releaseModEnv])),
            centsPitch: modEnvPitch,
            centsFiltro: modEnvFiltro,
          }
          : null,
        reverb: Math.max(0, Math.min(1000, g[G.reverbEffectsSend])) / 1000,
        claseExclusiva: g[G.exclusiveClass],
      });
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
