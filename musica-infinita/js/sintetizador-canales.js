/*
 * Sintetizador: canales, volumen, tempo y el paso de cada evento a su voz.
 *
 * Solo navegador. Se carga antes de sintetizador.js, que enchufa estos métodos al prototipo de Motor.
 */
(function (raiz) {
  'use strict';

  const { CANAL_BATERIA } = raiz.Comun;
  const { CANALES, CANAL_GENERICO } = raiz.SintetizadorConfig;

  const metodos = {
    crearCanal: function (conf) {
      const ctx = this.ctx;
      const entrada = ctx.createGain();
      entrada.gain.value = conf.vol;
      const pan = ctx.createStereoPanner();
      pan.pan.value = conf.pan;
      const rev = ctx.createGain();
      rev.gain.value = conf.rev;
      const eco = ctx.createGain();
      eco.gain.value = conf.eco;
      entrada.connect(pan);
      pan.connect(this.mezcla);
      pan.connect(rev);
      rev.connect(this.reverbEnvio);
      pan.connect(eco);
      eco.connect(this.ecoEnvio);
      return { entrada: entrada, pan: pan, rev: rev, eco: eco, conf: conf };
    },

    /** Modo «MIDI tal cual»: todos los canales iguales, como un reproductor normal. */
    modoMidi: function (activo) {
      for (let c = 0; c < 16; c++) {
        const conf = activo ? CANAL_GENERICO : CANALES[c] || CANAL_GENERICO;
        const k = this.canales[c];
        k.entrada.gain.value = activo ? (c === CANAL_BATERIA ? 0.6 : 0.5) : conf.vol;
        k.pan.pan.value = activo ? 0 : conf.pan;
        k.rev.gain.value = conf.rev;
        k.eco.gain.value = activo ? 0 : conf.eco;
      }
    },

    ponerTempo: function (bpm, cuando) {
      const t = cuando == null ? this.ctx.currentTime : cuando;
      const pulso = 60 / bpm;
      this.ecoI.delayTime.setTargetAtTime(Math.min(1.9, pulso * 0.75), t, 0.2);
      this.ecoD.delayTime.setTargetAtTime(Math.min(1.9, pulso * 0.75), t, 0.2);
    },

    ponerReverb: function (cantidad) {
      this.reverbVuelta.gain.setTargetAtTime(cantidad, this.ctx.currentTime, 0.5);
    },

    ponerVolumen: function (v) {
      this.volumen.gain.setTargetAtTime(v, this.ctx.currentTime, 0.05);
    },

    ponerSoundFont: function (sf) {
      this.sf = sf;
      this.buffersSf.clear();
    },

    /** Toca un evento del generador en el tiempo de audio t. */
    tocar: function (ev, t) {
      if (ev.tipo === 'info') return;
      const canal = this.canales[ev.canal & 15];
      if (this.sf) this.tocarSf(ev, t, canal);
      else if (ev.canal === CANAL_BATERIA) this.tocarBateria(ev, t, canal);
      else this.tocarInterno(ev, t, canal);
      if (this.alTocar) this.alTocar(ev, t);
      this.purgarVoces(t);
    },

    registrar: function (voz) {
      this.voces.push(voz);
      if (this.voces.length > this.maxVoces) {
        // roba la voz más vieja
        const vieja = this.voces.shift();
        this.apagar(vieja, Math.max(this.ctx.currentTime, voz.inicio - 0.01), 0.03);
      }
    },

    /** Olvida las voces que ya terminaron, para que la lista no crezca sin fin. */
    purgarVoces: function (t) {
      if (this.voces.length < 32) return;
      this.voces = this.voces.filter(function (v) { return v.fin > t - 0.1; });
    },

    apagar: function (voz, t, rel) {
      try {
        voz.gain.gain.cancelScheduledValues(t);
        voz.gain.gain.setTargetAtTime(0, t, rel / 4);
        for (const f of voz.fuentes) f.stop(t + rel);
      } catch (e) {
        // la fuente ya terminó
      }
      voz.fin = Math.min(voz.fin, t + rel);
    },

    /** Silencia todo lo que suena o está programado. */
    silenciar: function () {
      const t = this.ctx.currentTime;
      for (const v of this.voces) this.apagar(v, t, 0.06);
      this.voces = [];
    },
  };

  raiz.SintetizadorCanales = { metodos: metodos };
})(typeof globalThis !== 'undefined' ? globalThis : this);
