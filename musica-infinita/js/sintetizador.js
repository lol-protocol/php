/*
 * Sintetizador en Web Audio: toca los eventos del generador (o de un MIDI) con
 * instrumentos propios o con una SoundFont (.sf2 o .sf3), y los pasa por una cadena de mezcla:
 * reverberación de convolución, eco, compresor y limitador.
 *
 * Solo navegador (usa AudioContext u OfflineAudioContext). Necesita sf2.js y dsp.js antes.
 * Los instrumentos propios se calculan en dsp.js.
 *
 * Instrumentos propios, sin muestras grabadas:
 *   - percutidos (piano, piano eléctrico, campanas, mazos, cuerdas pulsadas, bajo, batería):
 *     se calculan una vez por nota en JavaScript (síntesis aditiva con parciales que se
 *     apagan a su ritmo, FM, Karplus-Strong) y se guardan en caché como AudioBuffer, así
 *     que suenan como una muestra y cuestan poco al tocarlos;
 *   - sostenidos (cuerdas, pads, coro, órgano, vientos, leads): osciladores con formas de
 *     onda propias, filtros, vibrato y envolventes, en tiempo real.
 *
 * El código vive en sintetizador-config.js, sintetizador-canales.js, sintetizador-interno.js y
 * sintetizador-sf.js; este archivo tiene el constructor del motor y junta sus piezas.
 */
(function (raiz) {
  'use strict';

  const { impulso } = raiz.Dsp;
  const { CANALES, CANAL_GENERICO, NIVELADOR } = raiz.SintetizadorConfig;

  // ------------------------------------------------------------ motor

  function Motor(ctx, opciones) {
    opciones = opciones || {};
    this.ctx = ctx;
    this.sf = null;
    // pre-render por receta y nota; se puede compartir entre contextos (exportación por tramos)
    this.buffers = opciones.cache || new Map();
    this.buffersSf = new Map(); // AudioBuffer por muestra de la SoundFont
    this.voces = [];
    this.maxVoces = opciones.maxVoces || 96;
    this.alTocar = null;
    this.ondas = {};

    // salida: mezcla -> nivelador -> compresor -> limitador -> [analizador, grabación] -> volumen -> destino
    this.mezcla = ctx.createGain();
    // El nivelador iguala la sonoridad entre secciones y estilos: una compresión lenta y fuerte
    // que baja lo que está muy alto y, con su ganancia de compensación, deja lo suave más cerca.
    // Sin él, dos secciones del mismo estilo llegaban a diferir 6 LU (medido con LUFS).
    this.nivelador = ctx.createDynamicsCompressor();
    this.nivelador.threshold.value = NIVELADOR.umbral;
    this.nivelador.knee.value = NIVELADOR.rodilla;
    this.nivelador.ratio.value = NIVELADOR.razon;
    this.nivelador.attack.value = NIVELADOR.ataque;
    this.nivelador.release.value = NIVELADOR.liberacion;
    this.compensacion = ctx.createGain();
    this.compensacion.gain.value = Math.pow(10, NIVELADOR.compensacionDb / 20);
    this.compresor = ctx.createDynamicsCompressor();
    this.compresor.threshold.value = -16;
    this.compresor.knee.value = 12;
    this.compresor.ratio.value = 3;
    this.compresor.attack.value = 0.006;
    this.compresor.release.value = 0.25;
    this.limitador = ctx.createDynamicsCompressor();
    this.limitador.threshold.value = -2;
    this.limitador.knee.value = 0;
    this.limitador.ratio.value = 20;
    this.limitador.attack.value = 0.001;
    this.limitador.release.value = 0.1;
    this.postMezcla = ctx.createGain();
    this.postMezcla.gain.value = 0.9;
    this.volumen = ctx.createGain();
    this.volumen.gain.value = opciones.volumen == null ? 0.8 : opciones.volumen;
    this.mezcla.connect(this.nivelador);
    this.nivelador.connect(this.compensacion);
    this.compensacion.connect(this.compresor);
    this.compresor.connect(this.limitador);
    this.limitador.connect(this.postMezcla);
    this.postMezcla.connect(this.volumen);
    this.volumen.connect(ctx.destination);
    // el punto de donde se graba y se analiza (antes del volumen: no depende de él)
    this.salida = this.postMezcla;

    // reverberación
    this.reverb = ctx.createConvolver();
    this.reverb.buffer = impulso(ctx, 3.2, 17);
    this.reverbVuelta = ctx.createGain();
    this.reverbVuelta.gain.value = 0.55;
    this.reverbEnvio = ctx.createGain();
    this.reverbEnvio.connect(this.reverb);
    this.reverb.connect(this.reverbVuelta);
    this.reverbVuelta.connect(this.mezcla);

    // eco estéreo (ping-pong), sincronizado con el tempo
    this.ecoEnvio = ctx.createGain();
    this.ecoI = ctx.createDelay(2);
    this.ecoD = ctx.createDelay(2);
    this.ecoFiltro = ctx.createBiquadFilter();
    this.ecoFiltro.type = 'lowpass';
    this.ecoFiltro.frequency.value = 2800;
    this.ecoRealim = ctx.createGain();
    this.ecoRealim.gain.value = 0.32;
    const merger = ctx.createChannelMerger(2);
    this.ecoEnvio.connect(this.ecoFiltro);
    this.ecoFiltro.connect(this.ecoI);
    this.ecoI.connect(this.ecoD);
    this.ecoD.connect(this.ecoRealim);
    this.ecoRealim.connect(this.ecoFiltro);
    this.ecoI.connect(merger, 0, 0);
    this.ecoD.connect(merger, 0, 1);
    const ecoVuelta = ctx.createGain();
    ecoVuelta.gain.value = 0.5;
    merger.connect(ecoVuelta);
    ecoVuelta.connect(this.mezcla);
    ecoVuelta.connect(this.reverbEnvio);
    this.ponerTempo(100);

    this.canales = [];
    for (let c = 0; c < 16; c++) this.canales.push(this.crearCanal(CANALES[c] || CANAL_GENERICO));
  }

  // El resto de los métodos vive en módulos por tema, que se enchufan al prototipo.
  Object.assign(
    Motor.prototype,
    raiz.SintetizadorCanales.metodos,
    raiz.SintetizadorInterno.metodos,
    raiz.SintetizadorSf.metodos
  );

  raiz.Sintetizador = { Motor: Motor, constanteDeCaida: raiz.SintetizadorSf.constanteDeCaida, CANALES: raiz.SintetizadorConfig.CANALES, NIVELADOR: raiz.SintetizadorConfig.NIVELADOR };
})(typeof globalThis !== 'undefined' ? globalThis : this);
