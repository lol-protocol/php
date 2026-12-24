/*
 * Sintetizador: instrumentos propios (percutidos en caché y sostenidos en tiempo real) y la batería.
 *
 * Solo navegador (las pruebas lo cargan con Node). Se carga antes de sintetizador.js, que enchufa estos métodos al
 * prototipo de Motor. Los timbres sostenidos y sus envolventes viven en sintetizador-timbres.js.
 */
(function (raiz) {
  'use strict';

  const { frecuencia, receta, PRERENDER, renderizar, renderizarBateria, ruido } = raiz.Dsp;
  const enNode = typeof module !== 'undefined' && module.exports;
  const { ENVOLVENTES, ENVOLVENTE_POR_OMISION, TIMBRES } = enNode ? require('./sintetizador-timbres.js') : raiz.SintetizadorTimbres;

  // La batería General MIDI repite algunos golpes: se tocan con el muestreo del que se parecen.
  const GOLPE_EQUIVALENTE = { 35: 36, 44: 42, 40: 38 };

  // Cuánto tarda en apagarse (s) cada instrumento percutido al soltar la nota; el resto, 1.2.
  const LIBERACION_PERCUTIDOS = { piano: 0.35, epiano: 0.3, clave: 0.12, guitarra: 0.25, bajo: 0.12, pizzicato: 0.1 };
  const LIBERACION_PERCUTIDOS_POR_OMISION = 1.2;

  // Charles (42 y 46) al centro-derecha; toms (41 a 50) repartidos de izquierda a derecha.
  function panBateria(nota) {
    if (nota === 42 || nota === 46) return 0.3;
    if (nota >= 41 && nota <= 50) return (nota - 45) / 12;
    return 0;
  }

  // Un instrumento percutido ya está calculado como muestra: se toca con un filtro que abre con la
  // velocidad (la velocidad cambia el brillo, no solo el volumen) y se apaga al soltar la nota.
  function tocarPercutido(motor, tipo, ev, t, g) {
    const ctx = motor.ctx;
    const vel = ev.vel / 127;
    const b = motor.bufferInterno(tipo, ev.nota);
    const src = ctx.createBufferSource();
    src.buffer = b;
    const filtro = ctx.createBiquadFilter();
    filtro.type = 'lowpass';
    filtro.frequency.value = Math.min(18000, frecuencia(ev.nota) * (2.5 + vel * vel * 22));
    filtro.Q.value = 0.5;
    src.connect(filtro);
    filtro.connect(g);
    const amp = 0.25 + 0.75 * vel * vel;
    const liberacion = LIBERACION_PERCUTIDOS[tipo] || LIBERACION_PERCUTIDOS_POR_OMISION;
    g.gain.setValueAtTime(amp, t);
    const fuera = Math.min(t + ev.dur, t + b.duration);
    g.gain.setValueAtTime(amp, fuera);
    g.gain.setTargetAtTime(0, fuera, liberacion / 4);
    src.start(t);
    src.stop(fuera + liberacion + 0.05);
    motor.registrar({ fuentes: [src], gain: g, inicio: t, fin: fuera + liberacion });
  }

  // Un instrumento sostenido se sintetiza en tiempo real: osciladores, un filtro, vibrato y una
  // envolvente ADSR que cierra al soltar la nota.
  function tocarSostenido(motor, tipo, ev, t, g) {
    const ctx = motor.ctx;
    const vel = ev.vel / 127;
    const f = frecuencia(ev.nota);
    const fin = t + ev.dur;
    const [ataque, decae, sustain, liberacion] = ENVOLVENTES[tipo] || ENVOLVENTE_POR_OMISION;
    const amp = (0.2 + 0.6 * vel) * 0.55;
    const fuentes = [];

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

    (TIMBRES[tipo] || TIMBRES.sierra)({ motor: motor, g: g, f: f, vel: vel, t: t, ataque: ataque, salida: salida, fuentes: fuentes, osc: osc, vibrato: vibrato });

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
    motor.registrar({ fuentes: fuentes, gain: g, inicio: t, fin: suelta + liberacion * 1.5 });
  }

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
      const nota = GOLPE_EQUIVALENTE[ev.nota] || ev.nota;
      const b = this.bufferInterno('bateria', nota);
      const src = ctx.createBufferSource();
      src.buffer = b;
      const g = ctx.createGain();
      const vel = ev.vel / 127;
      g.gain.value = vel * vel * 0.9;
      const pan = ctx.createStereoPanner();
      pan.pan.value = panBateria(nota);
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
      const tipo = receta(ev.programa);
      const g = this.ctx.createGain();
      g.connect(canal.entrada);
      if (PRERENDER.has(tipo)) tocarPercutido(this, tipo, ev, t, g);
      else tocarSostenido(this, tipo, ev, t, g);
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
