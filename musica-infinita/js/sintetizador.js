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

  /** Un compresor con sus cinco ajustes (umbral en dB, rodilla, razón, ataque y liberación en segundos). */
  function crearCompresor(ctx, umbral, rodilla, razon, ataque, liberacion) {
    const c = ctx.createDynamicsCompressor();
    c.threshold.value = umbral;
    c.knee.value = rodilla;
    c.ratio.value = razon;
    c.attack.value = ataque;
    c.release.value = liberacion;
    return c;
  }

  /** Un nodo de ganancia ya puesto en `valor`. */
  function crearGanancia(ctx, valor) {
    const g = ctx.createGain();
    g.gain.value = valor;
    return g;
  }

  /** La cadena de salida: mezcla -> nivelador -> compresor -> limitador -> [analizador, grabación] -> volumen -> destino. */
  function armarSalida(motor, ctx, volumen) {
    motor.mezcla = ctx.createGain();
    // El nivelador iguala la sonoridad entre secciones y estilos: una compresión lenta y fuerte
    // que baja lo que está muy alto y, con su ganancia de compensación, deja lo suave más cerca.
    // Sin él, dos secciones del mismo estilo llegaban a diferir 6 LU (medido con LUFS).
    motor.nivelador = crearCompresor(ctx, NIVELADOR.umbral, NIVELADOR.rodilla, NIVELADOR.razon, NIVELADOR.ataque, NIVELADOR.liberacion);
    motor.compensacion = crearGanancia(ctx, Math.pow(10, NIVELADOR.compensacionDb / 20));
    motor.compresor = crearCompresor(ctx, -16, 12, 3, 0.006, 0.25);
    motor.limitador = crearCompresor(ctx, -2, 0, 20, 0.001, 0.1);
    motor.postMezcla = crearGanancia(ctx, 0.9);
    motor.volumen = crearGanancia(ctx, volumen == null ? 0.8 : volumen);
    motor.mezcla.connect(motor.nivelador);
    motor.nivelador.connect(motor.compensacion);
    motor.compensacion.connect(motor.compresor);
    motor.compresor.connect(motor.limitador);
    motor.limitador.connect(motor.postMezcla);
    motor.postMezcla.connect(motor.volumen);
    motor.volumen.connect(ctx.destination);
    // el punto de donde se graba y se analiza (antes del volumen: no depende de él)
    motor.salida = motor.postMezcla;
  }

  /** La reverberación: un envío que vuelve a la mezcla. */
  function armarReverb(motor, ctx) {
    motor.reverb = ctx.createConvolver();
    motor.reverb.buffer = impulso(ctx, 3.2, 17);
    motor.reverbVuelta = crearGanancia(ctx, 0.55);
    motor.reverbEnvio = ctx.createGain();
    motor.reverbEnvio.connect(motor.reverb);
    motor.reverb.connect(motor.reverbVuelta);
    motor.reverbVuelta.connect(motor.mezcla);
  }

  /** El eco estéreo (ping-pong), sincronizado con el tempo; vuelve a la mezcla y a la reverberación. */
  function armarEco(motor, ctx) {
    motor.ecoEnvio = ctx.createGain();
    motor.ecoI = ctx.createDelay(2);
    motor.ecoD = ctx.createDelay(2);
    motor.ecoFiltro = ctx.createBiquadFilter();
    motor.ecoFiltro.type = 'lowpass';
    motor.ecoFiltro.frequency.value = 2800;
    motor.ecoRealim = crearGanancia(ctx, 0.32);
    const merger = ctx.createChannelMerger(2);
    motor.ecoEnvio.connect(motor.ecoFiltro);
    motor.ecoFiltro.connect(motor.ecoI);
    motor.ecoI.connect(motor.ecoD);
    motor.ecoD.connect(motor.ecoRealim);
    motor.ecoRealim.connect(motor.ecoFiltro);
    motor.ecoI.connect(merger, 0, 0);
    motor.ecoD.connect(merger, 0, 1);
    const ecoVuelta = crearGanancia(ctx, 0.5);
    merger.connect(ecoVuelta);
    ecoVuelta.connect(motor.mezcla);
    ecoVuelta.connect(motor.reverbEnvio);
  }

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

    armarSalida(this, ctx, opciones.volumen);
    armarReverb(this, ctx);
    armarEco(this, ctx);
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
