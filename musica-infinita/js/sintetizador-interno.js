/*
 * Sintetizador: instrumentos propios (percutidos en caché y sostenidos en tiempo real) y la batería.
 *
 * Solo navegador. Se carga antes de sintetizador.js, que enchufa estos métodos al prototipo de Motor.
 */
(function (raiz) {
  'use strict';

  const { frecuencia, receta, PRERENDER, renderizar, renderizarBateria, ruido } = raiz.Dsp;

  const metodos = {
    bufferInterno: function (tipo, nota) {
      const clave = tipo + ':' + nota;
      let b = this.buffers.get(clave);
      if (!b) {
        const x = tipo === 'bateria' ? renderizarBateria(nota, this.ctx.sampleRate) : renderizar(tipo, nota, this.ctx.sampleRate);
        b = this.ctx.createBuffer(1, x.length, this.ctx.sampleRate);
        b.copyToChannel ? b.copyToChannel(x, 0) : b.getChannelData(0).set(x);
        this.buffers.set(clave, b);
      }
      return b;
    },

    tocarBateria: function (ev, t, canal) {
      const ctx = this.ctx;
      const nota = { 35: 36, 44: 42, 40: 38 }[ev.nota] || ev.nota;
      const b = this.bufferInterno('bateria', nota);
      const src = ctx.createBufferSource();
      src.buffer = b;
      const g = ctx.createGain();
      const vel = ev.vel / 127;
      g.gain.value = vel * vel * 0.9;
      const pan = ctx.createStereoPanner();
      pan.pan.value = nota === 42 || nota === 46 ? 0.3 : nota >= 41 && nota <= 50 && nota !== 42 && nota !== 46 ? (nota - 45) / 12 : 0;
      src.connect(g);
      g.connect(pan);
      pan.connect(canal.entrada);
      // el charles abierto se corta al cerrarlo (clase exclusiva)
      if (nota === 42) {
        for (const v of this.voces) if (v.clase === 'charles' && v.fin > t) this.apagar(v, t, 0.02);
      }
      src.start(t);
      const voz = { fuentes: [src], gain: g, inicio: t, fin: t + b.duration, clase: nota === 46 ? 'charles' : null };
      this.registrar(voz);
    },

    tocarInterno: function (ev, t, canal) {
      const ctx = this.ctx;
      const tipo = receta(ev.programa);
      const vel = ev.vel / 127;
      const f = frecuencia(ev.nota);
      const fin = t + ev.dur;
      const g = ctx.createGain();
      g.connect(canal.entrada);
      let fuentes = [];
      let liberacion;

      if (PRERENDER.has(tipo)) {
        const b = this.bufferInterno(tipo, ev.nota);
        const src = ctx.createBufferSource();
        src.buffer = b;
        // la velocidad cambia el brillo, no solo el volumen
        const filtro = ctx.createBiquadFilter();
        filtro.type = 'lowpass';
        filtro.frequency.value = Math.min(18000, f * (2.5 + vel * vel * 22));
        filtro.Q.value = 0.5;
        src.connect(filtro);
        filtro.connect(g);
        const amp = 0.25 + 0.75 * vel * vel;
        liberacion = { piano: 0.35, epiano: 0.3, clave: 0.12, guitarra: 0.25, bajo: 0.12, pizzicato: 0.1 }[tipo] || 1.2;
        g.gain.setValueAtTime(amp, t);
        const fuera = Math.min(fin, t + b.duration);
        g.gain.setValueAtTime(amp, fuera);
        g.gain.setTargetAtTime(0, fuera, liberacion / 4);
        src.start(t);
        src.stop(fuera + liberacion + 0.05);
        fuentes = [src];
        this.registrar({ fuentes: fuentes, gain: g, inicio: t, fin: fuera + liberacion });
        return;
      }

      // sostenidos en tiempo real
      const env = {
        cuerdas: [0.18, 0.3, 0.85, 0.5],
        pad: [0.7, 1, 0.8, 1.6],
        coro: [0.3, 0.4, 0.8, 0.8],
        organo: [0.01, 0.1, 0.95, 0.08],
        metal: [0.05, 0.25, 0.7, 0.2],
        cana: [0.04, 0.2, 0.8, 0.12],
        flauta: [0.06, 0.2, 0.85, 0.15],
        cuadrada: [0.005, 0.15, 0.6, 0.06],
        sierra: [0.01, 0.2, 0.7, 0.1],
        bajoSinte: [0.005, 0.25, 0.6, 0.08],
      }[tipo] || [0.02, 0.2, 0.7, 0.2];
      const ataque = env[0];
      const decae = env[1];
      const sustain = env[2];
      liberacion = env[3];
      const amp = (0.2 + 0.6 * vel) * 0.55;

      const salida = ctx.createBiquadFilter();
      salida.type = 'lowpass';
      salida.Q.value = 0.7;
      salida.connect(g);

      const osc = (forma, detune, nivel) => {
        const o = ctx.createOscillator();
        if (typeof forma === 'string') o.type = forma;
        else o.setPeriodicWave(forma);
        o.frequency.value = f;
        o.detune.value = detune || 0;
        const og = ctx.createGain();
        og.gain.value = nivel;
        o.connect(og);
        og.connect(salida);
        fuentes.push(o);
        return o;
      };

      const vibrato = (prof, retardo, velocidad) => {
        const l = ctx.createOscillator();
        l.frequency.value = velocidad || 5.3;
        const lg = ctx.createGain();
        lg.gain.setValueAtTime(0, t);
        lg.gain.linearRampToValueAtTime(prof, t + retardo + 0.4);
        l.connect(lg);
        for (const o of fuentes) if (o.detune) lg.connect(o.detune);
        fuentes.push(l);
      };

      switch (tipo) {
        case 'cuerdas':
          osc('sawtooth', -7, 0.4);
          osc('sawtooth', 6, 0.4);
          osc('sawtooth', 0, 0.3);
          salida.frequency.setValueAtTime(f * 2, t);
          salida.frequency.linearRampToValueAtTime(Math.min(9000, f * (4 + vel * 4)), t + ataque * 1.5);
          vibrato(9, 0.3, 5.5);
          break;
        case 'pad': {
          osc('sawtooth', -11, 0.3);
          osc('sawtooth', 9, 0.3);
          osc(this.onda('suave'), 0, 0.5);
          salida.frequency.setValueAtTime(400, t);
          salida.frequency.linearRampToValueAtTime(Math.min(4000, f * 3 + 600), t + ataque * 2);
          const lfo = ctx.createOscillator();
          lfo.frequency.value = 0.15;
          const lg = ctx.createGain();
          lg.gain.value = 250;
          lfo.connect(lg);
          lg.connect(salida.frequency);
          fuentes.push(lfo);
          break;
        }
        case 'coro': {
          osc('sawtooth', -8, 0.35);
          osc('sawtooth', 8, 0.35);
          // formantes de "a"
          salida.type = 'bandpass';
          salida.frequency.value = 800;
          salida.Q.value = 2;
          const f2 = ctx.createBiquadFilter();
          f2.type = 'bandpass';
          f2.frequency.value = 1200;
          f2.Q.value = 3;
          const g2 = ctx.createGain();
          g2.gain.value = 0.6;
          // segunda vía en paralelo para el segundo formante
          const o3 = ctx.createOscillator();
          o3.type = 'sawtooth';
          o3.frequency.value = f;
          o3.connect(f2);
          f2.connect(g2);
          g2.connect(g);
          fuentes.push(o3);
          vibrato(7, 0.2, 5);
          break;
        }
        case 'organo':
          osc(this.onda('organo'), 0, 0.8);
          osc(this.onda('organo'), 4, 0.3);
          salida.frequency.value = 9000;
          vibrato(4, 0, 6.5);
          break;
        case 'metal':
          osc('sawtooth', 0, 0.6);
          osc('sawtooth', 5, 0.3);
          salida.frequency.setValueAtTime(f * 1.2, t);
          salida.frequency.linearRampToValueAtTime(Math.min(8000, f * (3 + vel * 5)), t + 0.08);
          salida.frequency.setTargetAtTime(f * 3, t + 0.1, 0.3);
          vibrato(6, 0.3, 5);
          break;
        case 'cana':
          osc(this.onda('clarinete'), 0, 0.8);
          salida.frequency.value = Math.min(7000, f * 5);
          vibrato(6, 0.25, 5.2);
          break;
        case 'flauta': {
          osc('sine', 0, 0.8);
          osc('triangle', 0, 0.18);
          salida.frequency.value = Math.min(9000, f * 6);
          vibrato(10, 0.2, 5);
          // soplo
          const nb = this.bufferRuido();
          const ns = ctx.createBufferSource();
          ns.buffer = nb;
          ns.loop = true;
          const nf = ctx.createBiquadFilter();
          nf.type = 'bandpass';
          nf.frequency.value = f * 2;
          nf.Q.value = 3;
          const ng = ctx.createGain();
          ng.gain.value = 0.05;
          ns.connect(nf);
          nf.connect(ng);
          ng.connect(salida);
          fuentes.push(ns);
          break;
        }
        case 'cuadrada':
          osc(this.onda('pulso25'), 0, 0.5);
          salida.frequency.value = 12000;
          vibrato(8, 0.35, 6);
          break;
        case 'bajoSinte':
          osc('sawtooth', 0, 0.55);
          osc('square', -1200, 0.35);
          salida.Q.value = 4;
          salida.frequency.setValueAtTime(2200, t);
          salida.frequency.setTargetAtTime(280, t + 0.005, 0.09);
          break;
        default: // sierra
          osc('sawtooth', -5, 0.45);
          osc('sawtooth', 5, 0.45);
          salida.frequency.value = Math.min(6000, f * 6);
          vibrato(10, 0.3, 5.5);
      }

      // envolvente ADSR
      const gn = g.gain;
      gn.setValueAtTime(0, t);
      gn.linearRampToValueAtTime(amp, t + ataque);
      gn.setTargetAtTime(amp * sustain, t + ataque, decae / 3);
      const suelta = Math.max(fin, t + ataque);
      gn.setTargetAtTime(0, suelta, liberacion / 4);
      for (const o of fuentes) {
        o.start(t);
        o.stop(suelta + liberacion * 1.5 + 0.05);
      }
      this.registrar({ fuentes: fuentes, gain: g, inicio: t, fin: suelta + liberacion * 1.5 });
    },

    onda: function (nombre) {
      if (this.ondas[nombre]) return this.ondas[nombre];
      const N = 64;
      const re = new Float32Array(N);
      const im = new Float32Array(N);
      for (let k = 1; k < N; k++) {
        let a = 0;
        if (nombre === 'organo') a = { 1: 1, 2: 0.7, 3: 0.5, 4: 0.4, 6: 0.25, 8: 0.2 }[k] || 0;
        else if (nombre === 'clarinete') a = k % 2 ? 1 / k : 0.04 / k;
        else if (nombre === 'pulso25') a = (2 / (Math.PI * k)) * Math.sin(Math.PI * k * 0.25);
        else if (nombre === 'suave') a = k <= 6 ? 1 / (k * k) : 0;
        im[k] = a;
      }
      this.ondas[nombre] = this.ctx.createPeriodicWave(re, im);
      return this.ondas[nombre];
    },

    bufferRuido: function () {
      if (this._ruido) return this._ruido;
      const sr = this.ctx.sampleRate;
      const b = this.ctx.createBuffer(1, sr, sr);
      const d = b.getChannelData(0);
      const r = ruido(99);
      for (let i = 0; i < d.length; i++) d[i] = r();
      this._ruido = b;
      return b;
    },
  };

  raiz.SintetizadorInterno = { metodos: metodos };
})(typeof globalThis !== 'undefined' ? globalThis : this);
