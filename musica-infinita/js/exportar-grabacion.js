/*
 * Exportador: grabación en vivo a FLAC (AudioWorklet, o ScriptProcessor si no hay).
 *
 * Solo navegador. Parte del exportador (ver exportar.js): se carga antes de él.
 */
(function (raiz) {
  'use strict';

  const F = raiz.Flac;
  const P = raiz.Planificador;

  function crear(app) {
    const estado = app.estado;
    const $ = app.$;
    const avisar = app.avisar;
    const alternar = app.alternar;
    const iniciarAudio = app.iniciarAudio;
    const descargar = app.descargar;

    const CODIGO_GRABADOR = [
      'class Grabador extends AudioWorkletProcessor {',
      '  constructor() { super(); this.buf = [new Float32Array(8192), new Float32Array(8192)]; this.n = 0; this.activo = true;',
      '    this.port.onmessage = (e) => { if (e.data === "fin") { this.vaciar(); this.port.postMessage("fin"); this.activo = false; } }; }',
      '  vaciar() { if (this.n) { this.port.postMessage([this.buf[0].slice(0, this.n), this.buf[1].slice(0, this.n)]); this.n = 0; } }',
      '  process(inputs) {',
      '    const e = inputs[0];',
      '    if (this.activo && e && e.length) {',
      '      const l = e[0], r = e[1] || e[0];',
      '      for (let i = 0; i < l.length; i++) { this.buf[0][this.n] = l[i]; this.buf[1][this.n] = r[i]; this.n++; if (this.n === 8192) this.vaciar(); }',
      '    }',
      '    return this.activo;',
      '  }',
      '}',
      'registerProcessor("grabador-musica-infinita", Grabador);',
    ].join('\n');

    async function alternarGrabacion() {
      if (estado.grabacion) return terminarGrabacion();
      await iniciarAudio();
      if (!estado.tocando) await alternar();
      const ctx = estado.ctx;
      const bits = Number(estado.ajustes.bits) === 24 ? 24 : 16;
      const enc = new F.CodificadorFlac({ frecuencia: ctx.sampleRate, canales: 2, bits: bits, etiquetas: { TITLE: 'Música infinita', COMMENT: 'semilla ' + estado.semillaSesion, DATE: new Date().toISOString().slice(0, 10) } });
      const g = { enc: enc, inicio: performance.now(), bits: bits };
      const silencio = ctx.createGain();
      silencio.gain.value = 0;
      silencio.connect(ctx.destination);
      try {
        if (!estado.workletListo) {
          const url = URL.createObjectURL(new Blob([CODIGO_GRABADOR], { type: 'application/javascript' }));
          await ctx.audioWorklet.addModule(url);
          estado.workletListo = true;
        }
        const nodo = new AudioWorkletNode(ctx, 'grabador-musica-infinita', { numberOfInputs: 1, numberOfOutputs: 1, channelCount: 2, channelCountMode: 'explicit' });
        nodo.port.onmessage = function (e) {
          if (e.data === 'fin') {
            if (g.alTerminar) g.alTerminar();
            return;
          }
          enc.agregar(e.data);
        };
        estado.motor.salida.connect(nodo);
        nodo.connect(silencio);
        g.nodo = nodo;
      } catch (e) {
        // sin AudioWorklet (o bloqueado en file://): ScriptProcessor, que está obsoleto pero funciona
        const sp = ctx.createScriptProcessor(4096, 2, 2);
        sp.onaudioprocess = function (ev) {
          const b = ev.inputBuffer;
          enc.agregar([b.getChannelData(0).slice(0), b.getChannelData(b.numberOfChannels > 1 ? 1 : 0).slice(0)]);
        };
        estado.motor.salida.connect(sp);
        sp.connect(silencio);
        g.nodo = sp;
      }
      g.silencio = silencio;
      estado.grabacion = g;
      $('grabar').classList.add('grabando');
      $('grabar').textContent = '■ Detener';
      g.timer = setInterval(function () {
        const s = Math.floor((performance.now() - g.inicio) / 1000);
        $('tiempo-grabacion').textContent = Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
      }, 500);
    }

    async function terminarGrabacion() {
      const g = estado.grabacion;
      estado.grabacion = null;
      clearInterval(g.timer);
      $('grabar').classList.remove('grabando');
      $('grabar').textContent = '● Grabar';
      $('tiempo-grabacion').textContent = '';
      if (g.nodo.port) {
        await new Promise(function (ok) {
          g.alTerminar = ok;
          g.nodo.port.postMessage('fin');
          setTimeout(ok, 1000);
        });
      }
      try { estado.motor.salida.disconnect(g.nodo); } catch (e) { /* ya estaba */ }
      g.nodo.disconnect();
      const partes = g.enc.terminar();
      descargar(new Blob(partes, { type: 'audio/flac' }), P.nombreArchivo('flac'));
      avisar('Grabación lista: ' + Math.round(g.enc.totalMuestras / g.enc.frecuencia) + ' s en FLAC de ' + g.bits + ' bits.');
    }

    return { alternarGrabacion: alternarGrabacion };
  }

  raiz.ExportarGrabacion = { crear: crear };
})(window);
