/*
 * Sintetizador: tocar con una SoundFont: muestras, LFO, envolventes y precarga.
 *
 * Solo navegador. Se carga antes de sintetizador.js, que enchufa estos métodos al prototipo de Motor.
 */
(function (raiz) {
  'use strict';

  const SF = raiz.SoundFont;
  const { receta, PRERENDER } = raiz.Dsp;

  /** Constante de tiempo de la caída al nivel de sostén; un decaimiento de 0 s (el −12000 de SF2) es casi instantáneo, no «sin caída». */
  function constanteDeCaida(decaimiento) {
    return decaimiento > 0 ? decaimiento / 5 : 0.001;
  }

  /** Envolvente de modulación (retardo, ataque, mantenimiento, caída, sostén, liberación) hacia un AudioParam. */
  function envolventeMod(param, e, cents, t, suelta) {
    const t0 = t + e.retardo;
    param.setValueAtTime(0, t);
    param.setValueAtTime(0, t0);
    param.linearRampToValueAtTime(cents, t0 + Math.max(0.001, e.ataque));
    const tDec = t0 + e.ataque + e.sostenido;
    param.setValueAtTime(cents, tDec);
    param.setTargetAtTime(cents * e.sustain, tDec, constanteDeCaida(e.decaimiento));
    param.setTargetAtTime(0, Math.max(suelta, tDec), Math.min(4, e.liberacion) / 5);
  }

  const metodos = {
    bufferSf: function (reg) {
      // SoundFont 3: ya decodificado (o todavía no: precargarSf lo pide con tiempo)
      if (reg.comprimida) return SF.bufferDecodificado(this.sf, reg.muestra) || null;
      const clave = reg.muestra + ':' + reg.inicio + ':' + reg.fin;
      let b = this.buffersSf.get(clave);
      if (!b) {
        const datos = SF.datosMuestra(this.sf, reg.muestra, reg.inicio, reg.fin);
        const fr = Math.max(3000, Math.min(192000, reg.frecuencia || 44100));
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
        regs = regs.concat(SF.regiones(this.sf, ev.programa, ev.nota, ev.vel, ev.canal === 9));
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
      const ctx = this.ctx;
      const percusion = ev.canal === 9;
      const regs = SF.regiones(this.sf, ev.programa, ev.nota, ev.vel, percusion);
      if (!regs.length) {
        // la SoundFont no tiene ese instrumento: el interno lo cubre
        if (percusion) this.tocarBateria(ev, t, canal);
        else this.tocarInterno(ev, t, canal);
        return;
      }
      const fin = t + ev.dur;
      let faltaba = false;
      let tocadas = 0;
      for (const reg of regs) {
        const b = this.bufferSf(reg);
        if (!b) {
          // muestra comprimida que aún no está decodificada: se pide para la próxima vez
          faltaba = true;
          SF.decodificar(this.sf, reg.muestra, ctx).catch(function () {});
          continue;
        }
        if (reg.claseExclusiva) {
          for (const v of this.voces) {
            if (v.clase === 'sf' + reg.claseExclusiva && v.canal === ev.canal && v.fin > t) this.apagar(v, t, 0.01);
          }
        }
        const src = ctx.createBufferSource();
        src.buffer = b;
        src.playbackRate.value = reg.relacion;
        if (reg.bucle === 1 || reg.bucle === 3) {
          const ls = reg.comprimida ? reg.loopIni / reg.frecuencia : (reg.loopIni - reg.inicio) / b.sampleRate;
          const le = reg.comprimida ? reg.loopFin / reg.frecuencia : (reg.loopFin - reg.inicio) / b.sampleRate;
          if (le > ls && ls >= 0 && le <= b.duration + 1e-6) {
            src.loop = true;
            src.loopStart = ls;
            src.loopEnd = le;
          }
        }
        tocadas++;
        const e = reg.env;
        const rel = Math.min(4, e.liberacion);
        const t0 = t + e.retardo;
        const suelta = Math.max(fin, t0 + 0.01);
        let finVoz;
        if (!src.loop) finVoz = Math.min(suelta + rel, t + b.duration / reg.relacion + 0.01);
        else finVoz = suelta + rel;
        const fuentes = [src];

        // filtro (con la velocidad ya aplicada en sf2.js); se crea también si algo lo modula
        let nodo = src;
        const filtraMod = (reg.lfoMod && reg.lfoMod.centsFiltro) || (reg.envMod && reg.envMod.centsFiltro);
        let filtro = null;
        if (reg.filtroHz || filtraMod) {
          filtro = ctx.createBiquadFilter();
          filtro.type = 'lowpass';
          filtro.frequency.value = Math.max(30, Math.min(20000, reg.filtroHz || 18000));
          filtro.Q.value = Math.max(0.5, Math.pow(10, reg.filtroQ / 20) * 0.707);
          nodo.connect(filtro);
          nodo = filtro;
        }
        // trémolo del LFO de modulación
        if (reg.lfoMod && reg.lfoMod.cbVolumen) {
          const tg = ctx.createGain();
          tg.gain.value = 1;
          const prof = (reg.lfoMod.cbVolumen < 0 ? -1 : 1) * Math.min(0.95, 1 - Math.pow(10, -Math.abs(reg.lfoMod.cbVolumen) / 200));
          this.lfo(reg.lfoMod.frecuencia, reg.lfoMod.retardo, prof, tg.gain, t, finVoz + 0.05, fuentes);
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
        if (reg.vibrato) this.lfo(reg.vibrato.frecuencia, reg.vibrato.retardo, reg.vibrato.cents, src.detune, t, finVoz + 0.05, fuentes);
        if (reg.lfoMod && reg.lfoMod.centsPitch) this.lfo(reg.lfoMod.frecuencia, reg.lfoMod.retardo, reg.lfoMod.centsPitch, src.detune, t, finVoz + 0.05, fuentes);
        if (filtro && reg.lfoMod && reg.lfoMod.centsFiltro) this.lfo(reg.lfoMod.frecuencia, reg.lfoMod.retardo, reg.lfoMod.centsFiltro, filtro.detune, t, finVoz + 0.05, fuentes);
        if (reg.envMod && reg.envMod.centsPitch) envolventeMod(src.detune, reg.envMod, reg.envMod.centsPitch, t, suelta);
        if (filtro && reg.envMod && reg.envMod.centsFiltro) envolventeMod(filtro.detune, reg.envMod, reg.envMod.centsFiltro, t, suelta);

        // envolvente de volumen
        const pico = reg.ganancia * 0.9;
        const gn = g.gain;
        gn.setValueAtTime(0, t);
        gn.setValueAtTime(0, t0);
        gn.linearRampToValueAtTime(pico, t0 + Math.max(0.001, e.ataque));
        const tDec = t0 + e.ataque + e.sostenido;
        gn.setValueAtTime(pico, tDec);
        gn.setTargetAtTime(pico * e.sustain, tDec, constanteDeCaida(e.decaimiento));
        gn.setTargetAtTime(0, suelta, rel / 5);
        src.start(t);
        src.stop(finVoz + 0.05);
        this.registrar({ fuentes: fuentes, gain: g, inicio: t, fin: finVoz, canal: ev.canal, clase: reg.claseExclusiva ? 'sf' + reg.claseExclusiva : null });
      }
      // sin ninguna muestra lista (SoundFont 3 aún sin decodificar): la nota suena con el interno
      if (faltaba && !tocadas) {
        if (percusion) this.tocarBateria(ev, t, canal);
        else this.tocarInterno(ev, t, canal);
      }
    },

    /** Calcula de antemano los instrumentos de una lista de eventos (evita cortes al tocar). */
    precalentar: function (eventos) {
      if (this.sf) return this.precargarSf(eventos);
      for (const ev of eventos) {
        if (ev.tipo === 'info') continue;
        if (ev.canal === 9) this.bufferInterno('bateria', { 35: 36, 44: 42, 40: 38 }[ev.nota] || ev.nota);
        else {
          const tipo = receta(ev.programa);
          if (PRERENDER.has(tipo)) this.bufferInterno(tipo, ev.nota);
        }
      }
    },
  };

  raiz.SintetizadorSf = { metodos: metodos, constanteDeCaida: constanteDeCaida };
})(typeof globalThis !== 'undefined' ? globalThis : this);
