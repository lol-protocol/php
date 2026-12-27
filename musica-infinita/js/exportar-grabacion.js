/*
 * Exportador: grabación en vivo a FLAC (AudioWorklet, o ScriptProcessor si no hay).
 *
 * Solo navegador. Parte del exportador (ver exportar.js): se carga antes de él.
 */
(function (raiz) {
  'use strict';

  const F = raiz.Flac;
  const P = raiz.Planificador;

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

  function crear(app) {
    const estado = app.estado;
    const $ = app.$;
    const avisar = app.avisar;
    const alternar = app.alternar;
    const iniciarAudio = app.iniciarAudio;
    const descargar = app.descargar;

    /** Carga el código del grabador en el AudioWorklet (una vez por contexto de audio). */
    async function cargarWorklet(ctx) {
      const url = URL.createObjectURL(new Blob([CODIGO_GRABADOR], { type: 'application/javascript' }));
      try {
        await ctx.audioWorklet.addModule(url);
        estado.workletListo = true;
      } finally {
        URL.revokeObjectURL(url);
      }
    }

    /** Conecta lo que suena a un AudioWorklet que se lo pasa al codificador; devuelve el nodo. */
    function conectarWorklet(ctx, g, silencio) {
      const nodo = new AudioWorkletNode(ctx, 'grabador-musica-infinita', { numberOfInputs: 1, numberOfOutputs: 1, channelCount: 2, channelCountMode: 'explicit' });
      nodo.port.onmessage = function (e) {
        if (e.data === 'fin') {
          if (g.alTerminar) g.alTerminar();
          return;
        }
        g.enc.agregar(e.data);
      };
      estado.motor.salida.connect(nodo);
      nodo.connect(silencio);
      return nodo;
    }

    /** Lo mismo con un ScriptProcessor, que está obsoleto pero funciona donde no hay AudioWorklet. */
    function conectarScriptProcessor(ctx, g, silencio) {
      const sp = ctx.createScriptProcessor(4096, 2, 2);
      sp.onaudioprocess = function (ev) {
        const b = ev.inputBuffer;
        g.enc.agregar([b.getChannelData(0).slice(0), b.getChannelData(b.numberOfChannels > 1 ? 1 : 0).slice(0)]);
      };
      estado.motor.salida.connect(sp);
      sp.connect(silencio);
      return sp;
    }

    /** El reloj de «minutos:segundos» junto al botón de grabar. */
    function iniciarReloj(g) {
      return setInterval(function () {
        const s = Math.floor((performance.now() - g.inicio) / 1000);
        $('tiempo-grabacion').textContent = Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
      }, 500);
    }

    /** El botón de grabar, según haya una grabación en marcha o no. */
    function pintarBoton(grabando) {
      $('grabar').classList.toggle('grabando', grabando);
      $('grabar').textContent = grabando ? '■ Detener' : '● Grabar';
    }

    async function alternarGrabacion() {
      if (estado.grabacion) return terminarGrabacion();
      // otra pulsación mientras esta arranca (el audio y el worklet se cargan con await): no se empieza una segunda
      // grabación que dejaría la primera sin dueño, con su nodo conectado para siempre
      if (estado.iniciandoGrabacion) return undefined;
      estado.iniciandoGrabacion = true;
      try {
        await iniciarGrabacion();
      } finally {
        estado.iniciandoGrabacion = false;
      }
      return undefined;
    }

    async function iniciarGrabacion() {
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
        // sin el await cuando ya está cargado: no hay hueco entre crear la grabación y guardarla
        if (!estado.workletListo) await cargarWorklet(ctx);
        g.nodo = conectarWorklet(ctx, g, silencio);
      } catch (e) {
        // sin AudioWorklet (o bloqueado en file://): ScriptProcessor
        g.nodo = conectarScriptProcessor(ctx, g, silencio);
      }
      g.silencio = silencio;
      estado.grabacion = g;
      pintarBoton(true);
      g.timer = iniciarReloj(g);
    }

    async function terminarGrabacion() {
      const g = estado.grabacion;
      estado.grabacion = null;
      clearInterval(g.timer);
      pintarBoton(false);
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
      g.nodo.onaudioprocess = null;
      g.silencio.disconnect(); // si no, cada toma deja un nodo conectado a la salida
      const partes = g.enc.terminar();
      descargar(new Blob(partes, { type: 'audio/flac' }), P.nombreArchivo('flac'));
      avisar('Grabación lista: ' + Math.round(g.enc.totalMuestras / g.enc.frecuencia) + ' s en FLAC de ' + g.bits + ' bits.');
    }

    return { alternarGrabacion: alternarGrabacion };
  }

  raiz.ExportarGrabacion = { crear: crear };
})(window);
