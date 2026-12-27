/*
 * Sintetizador: tocar con una SoundFont: muestras, LFO, envolventes y precarga.
 *
 * Solo navegador. Se carga antes de sintetizador.js, que enchufa estos métodos al prototipo de Motor.
 */
(function (raiz) {
  'use strict';

  const { CANAL_BATERIA, acotar, golpeEquivalente } = raiz.Comun;
  const SF = raiz.SoundFont;
  const { receta, PRERENDER } = raiz.Dsp;

  /** Constante de tiempo de la caída al nivel de sostén; un decaimiento de 0 s (el −12000 de SF2) es casi instantáneo, no «sin caída». */
  function constanteDeCaida(decaimiento) {
    return decaimiento > 0 ? decaimiento / 5 : 0.001;
  }

  /** El nombre con el que se reconocen las voces de una clase exclusiva de la SoundFont. */
  function claseDeVoz(reg) {
    return 'sf' + reg.claseExclusiva;
  }

  /** Envolvente de modulación (retardo, ataque, mantenimiento, caída, sostén, liberación) hacia un AudioParam. */
  function programarEnvolventeMod(param, e, cents, t, suelta) {
    const t0 = t + e.retardo;
    param.setValueAtTime(0, t);
    param.setValueAtTime(0, t0);
    param.linearRampToValueAtTime(cents, t0 + Math.max(0.001, e.ataque));
    const tDec = t0 + e.ataque + e.sostenido;
    param.setValueAtTime(cents, tDec);
    param.setTargetAtTime(cents * e.sustain, tDec, constanteDeCaida(e.decaimiento));
    param.setTargetAtTime(0, Math.max(suelta, tDec), Math.min(4, e.liberacion) / 5);
  }

  /** La nota que la SoundFont no cubre la toca el sintetizador interno (o la batería interna, en el canal 10). */
  function tocarConElInterno(motor, ev, t, canal) {
    if (ev.canal === CANAL_BATERIA) motor.tocarBateria(ev, t, canal);
    else motor.tocarInterno(ev, t, canal);
  }

  /** Bucle de la muestra (modos 1 y 3 de la norma), si sus puntos caen dentro de la muestra. */
  function ponerBucle(src, b, reg) {
    if (reg.bucle !== 1 && reg.bucle !== 3) return;
    const ls = reg.comprimida ? reg.loopIni / reg.frecuencia : (reg.loopIni - reg.inicio) / b.sampleRate;
    const le = reg.comprimida ? reg.loopFin / reg.frecuencia : (reg.loopFin - reg.inicio) / b.sampleRate;
    if (le > ls && ls >= 0 && le <= b.duration + 1e-6) {
      src.loop = true;
      src.loopStart = ls;
      src.loopEnd = le;
    }
  }

  /** Envolvente de volumen: retardo, ataque, mantenimiento, caída al sostén y liberación. */
  function envolventeVolumen(g, reg, t, t0, suelta, rel) {
    const e = reg.env;
    const pico = reg.ganancia * 0.9;
    const gn = g.gain;
    gn.setValueAtTime(0, t);
    gn.setValueAtTime(0, t0);
    gn.linearRampToValueAtTime(pico, t0 + Math.max(0.001, e.ataque));
    const tDec = t0 + e.ataque + e.sostenido;
    gn.setValueAtTime(pico, tDec);
    gn.setTargetAtTime(pico * e.sustain, tDec, constanteDeCaida(e.decaimiento));
    gn.setTargetAtTime(0, suelta, rel / 5);
  }

  /** Una región de la SoundFont ya con su muestra: arma el grafo de audio de una voz y la registra. */
  function tocarRegion(motor, reg, b, ev, t, canal) {
    const ctx = motor.ctx;
    const fin = t + ev.dur;
    const src = ctx.createBufferSource();
    src.buffer = b;
    src.playbackRate.value = reg.relacion;
    ponerBucle(src, b, reg);
    const e = reg.env;
    const rel = Math.min(4, e.liberacion);
    const t0 = t + e.retardo;
    const suelta = Math.max(fin, t0 + 0.01);
    // sin bucle, la voz acaba cuando se agota la muestra, aunque la nota pida más
    const finVoz = src.loop ? suelta + rel : Math.min(suelta + rel, t + b.duration / reg.relacion + 0.01);
    const fuentes = [src];
    const oscilar = function (def, profundidad, destino) {
      motor.lfo(def.frecuencia, def.retardo, profundidad, destino, t, finVoz + 0.05, fuentes);
    };

    // filtro (con la velocidad ya aplicada en sf2.js); se crea también si algo lo modula
    let nodo = src;
    const filtraMod = (reg.lfoMod && reg.lfoMod.centsFiltro) || (reg.envMod && reg.envMod.centsFiltro);
    let filtro = null;
    if (reg.filtroHz || filtraMod) {
      filtro = ctx.createBiquadFilter();
      filtro.type = 'lowpass';
      filtro.frequency.value = acotar(reg.filtroHz || 18000, 30, 20000);
      filtro.Q.value = Math.max(0.5, Math.pow(10, reg.filtroQ / 20) * 0.707);
      nodo.connect(filtro);
      nodo = filtro;
    }
    // trémolo del LFO de modulación
    if (reg.lfoMod && reg.lfoMod.cbVolumen) {
      const tg = ctx.createGain();
      tg.gain.value = 1;
      const prof = (reg.lfoMod.cbVolumen < 0 ? -1 : 1) * Math.min(0.95, 1 - Math.pow(10, -Math.abs(reg.lfoMod.cbVolumen) / 200));
      oscilar(reg.lfoMod, prof, tg.gain);
      nodo.connect(tg);
      nodo = tg;
    }
    const g = ctx.createGain();
    const pan = ctx.createStereoPanner();
    pan.pan.value = reg.pan;
    nodo.connect(g);
    g.connect(pan);
    pan.connect(canal.entrada);

    // vibrato y LFO de modulación a la afinación; LFO y envolvente de modulación al filtro
    if (reg.vibrato) oscilar(reg.vibrato, reg.vibrato.cents, src.detune);
    if (reg.lfoMod && reg.lfoMod.centsPitch) oscilar(reg.lfoMod, reg.lfoMod.centsPitch, src.detune);
    if (filtro && reg.lfoMod && reg.lfoMod.centsFiltro) oscilar(reg.lfoMod, reg.lfoMod.centsFiltro, filtro.detune);
    if (reg.envMod && reg.envMod.centsPitch) programarEnvolventeMod(src.detune, reg.envMod, reg.envMod.centsPitch, t, suelta);
    if (filtro && reg.envMod && reg.envMod.centsFiltro) programarEnvolventeMod(filtro.detune, reg.envMod, reg.envMod.centsFiltro, t, suelta);

    envolventeVolumen(g, reg, t, t0, suelta, rel);
    src.start(t);
    src.stop(finVoz + 0.05);
    motor.registrar({ fuentes: fuentes, gain: g, inicio: t, fin: finVoz, canal: ev.canal, clase: reg.claseExclusiva ? claseDeVoz(reg) : null });
  }

  const metodos = {
    bufferSf: function (reg) {
      // SoundFont 3: ya decodificado (o todavía no: precargarSf lo pide con tiempo)
      if (reg.comprimida) return SF.bufferDecodificado(this.sf, reg.muestra) || null;
      const clave = reg.muestra + ':' + reg.inicio + ':' + reg.fin;
      let b = this.buffersSf.get(clave);
      if (!b) {
        const datos = SF.datosMuestra(this.sf, reg.muestra, reg.inicio, reg.fin);
        const fr = acotar(reg.frecuencia || 44100, 3000, 192000);
        b = this.ctx.createBuffer(1, Math.max(1, datos.length), fr);
        b.getChannelData(0).set(datos);
        this.buffersSf.set(clave, b);
      }
      return b;
    },

    /**
     * Decodifica de antemano las muestras comprimidas (SoundFont 3) que van a necesitar estos
     * eventos. Con una SoundFont 2 no hace nada. Devuelve una promesa.
     */
    precargarSf: function (eventos) {
      if (!this.sf || !this.sf.esSf3) return Promise.resolve();
      const vistos = new Set();
      let regs = [];
      for (const ev of eventos) {
        if (ev.tipo === 'info') continue;
        const clave = ev.canal + ':' + ev.programa + ':' + ev.nota + ':' + ev.vel;
        if (vistos.has(clave)) continue;
        vistos.add(clave);
        regs = regs.concat(SF.regiones(this.sf, ev.programa, ev.nota, ev.vel, ev.canal === CANAL_BATERIA));
      }
      return SF.precargar(this.sf, regs, this.ctx).catch(function (e) {
        console.warn('No se pudo decodificar una muestra de la SoundFont:', e);
      });
    },

    /** Un LFO (triangular, como pide la norma) hacia un AudioParam, con retardo. */
    lfo: function (frecuencia, retardo, profundidad, destino, t, fin, fuentes) {
      const ctx = this.ctx;
      const o = ctx.createOscillator();
      o.type = 'triangle';
      o.frequency.value = frecuencia;
      const g = ctx.createGain();
      g.gain.setValueAtTime(0, t);
      g.gain.setValueAtTime(profundidad, t + Math.max(0, retardo));
      o.connect(g);
      g.connect(destino);
      o.start(t);
      o.stop(fin);
      fuentes.push(o);
    },

    tocarSf: function (ev, t, canal) {
      const regs = SF.regiones(this.sf, ev.programa, ev.nota, ev.vel, ev.canal === CANAL_BATERIA);
      if (!regs.length) {
        // la SoundFont no tiene ese instrumento: el interno lo cubre
        tocarConElInterno(this, ev, t, canal);
        return;
      }
      let faltaba = false;
      let tocadas = 0;
      for (const reg of regs) {
        const b = this.bufferSf(reg);
        if (!b) {
          // muestra comprimida que aún no está decodificada: se pide para la próxima vez
          faltaba = true;
          SF.decodificar(this.sf, reg.muestra, this.ctx).catch(function () {});
          continue;
        }
        if (reg.claseExclusiva) {
          for (const v of this.voces) {
            if (v.clase === claseDeVoz(reg) && v.canal === ev.canal && v.fin > t) this.apagar(v, t, 0.01);
          }
        }
        tocadas++;
        tocarRegion(this, reg, b, ev, t, canal);
      }
      // sin ninguna muestra lista (SoundFont 3 aún sin decodificar): la nota suena con el interno
      if (faltaba && !tocadas) tocarConElInterno(this, ev, t, canal);
    },

    /** Calcula de antemano los instrumentos de una lista de eventos (evita cortes al tocar). */
    precalentar: function (eventos) {
      if (this.sf) return this.precargarSf(eventos);
      for (const ev of eventos) {
        if (ev.tipo === 'info') continue;
        if (ev.canal === CANAL_BATERIA) this.bufferInterno('bateria', golpeEquivalente(ev.nota));
        else {
          const tipo = receta(ev.programa);
          if (PRERENDER.has(tipo)) this.bufferInterno(tipo, ev.nota);
        }
      }
    },
  };

  raiz.SintetizadorSf = { metodos: metodos, constanteDeCaida: constanteDeCaida };
})(typeof globalThis !== 'undefined' ? globalThis : this);
