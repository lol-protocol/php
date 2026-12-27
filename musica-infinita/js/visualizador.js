/*
 * Visualizaciones al estilo de Winamp: el analizador de espectro clásico con sus picos que
 * caen, un osciloscopio, una «MilkDrop» (cada cuadro se dibuja sobre el anterior, acercado,
 * girado y deformado, con la onda encima), una lluvia de notas que muestra qué toca cada
 * voz, partículas que nacen de cada nota y de cada golpe de bombo, y una curva de Lissajous
 * en 3D que gira con la señal estéreo. Todas reaccionan al sonido (FFT y onda).
 *
 * Reaccionan además a la música: cada estilo trae su color y su grupo de ajustes de la
 * MilkDrop, que cambian al empezar cada sección. Los ajustes se pueden editar, guardar,
 * exportar e importar (ver panel-visual.js), y fijar para que no cambien solos.
 *
 * Lo que se puede calcular sin dibujar (ajustes, partículas, proyección, barras) está en
 * visual-puro.js y tiene sus pruebas. Aquí solo se dibuja.
 *
 * Este archivo tiene la clase (estado, ajustes, bucle y elección de modo). El dibujo de cada
 * visualización vive en visual-analizador.js, visual-notas.js, visual-radial.js, visual-3d.js,
 * visual-milkdrop.js y visual-milkdrop-gl.js (con sus shaders en visual-shaders.js), que se
 * cargan antes y se enchufan al prototipo.
 *
 * Solo navegador. La MilkDrop usa WebGL2; sin WebGL2 cae a una versión en canvas 2D.
 */
(function (raiz) {
  'use strict';

  const VP = raiz.VisualPuro;

  // Cada visualización: su clave, su nombre en el desplegable y el método que la dibuja. La MilkDrop
  // no tiene método único: depende de si hay WebGL (ver dibujar).
  const VISUALIZACIONES = [
    ['milkdrop', 'MilkDrop', null],
    ['espectro', 'Espectro', 'dibujarEspectro'],
    ['notas', 'Lluvia de notas', 'dibujarNotas'],
    ['osciloscopio', 'Osciloscopio', 'dibujarOsciloscopio'],
    ['particulas', 'Partículas', 'dibujarParticulas'],
    ['lissajous3d', 'Lissajous 3D', 'dibujarLissajous3d'],
    ['circular', 'Espectro circular', 'dibujarCircular'],
    ['tunel', 'Túnel de anillos', 'dibujarTunel'],
    ['kaleidoscopio', 'Caleidoscopio de ondas', 'dibujarKaleidoscopio'],
    ['cascada', 'Cascada', 'dibujarCascada'],
  ];
  const MODOS = VISUALIZACIONES.map(function (x) { return x[0]; });
  const NOMBRES_MODOS = Object.fromEntries(VISUALIZACIONES.map(function (x) { return [x[0], x[1]]; }));
  const METODO_DE_MODO = Object.fromEntries(VISUALIZACIONES.map(function (x) { return [x[0], x[2]]; }));

  // Ajustes de la MilkDrop. Se pasa de uno a otro de a poco.
  const PRESETS = VP.PRESETS;

  function Visualizador(canvas, motor) {
    this.canvas = canvas;
    this.motor = motor;
    this.modo = null;
    this.notas = [];
    this.info = null;
    this.activo = false;
    this.t0 = performance.now();
    this.barras = null;
    this.energiaMedia = 0;
    this.pulso = 0;
    this.presetActual = Object.assign({}, PRESETS[0]);
    this.presetObjetivo = PRESETS[0];
    this.cambioPreset = performance.now();
    this.indicePreset = 0;
    this.movimientoReducido = false; // menos movimiento: ajustes suavizados, sin latidos ni anillos (ver ponerMovimientoReducido)
    this.presetsUsuario = []; // ajustes propios (ver panel-visual.js)
    this.fijo = false; // con true, los ajustes no cambian solos
    this.matiz = 190; // color de la paleta, que sigue al estilo de la música
    this.matizObjetivo = 190;
    this.deriva = 0;
    this.particulas = VP.crearParticulas(700);
    this.ultimoCuadro = performance.now();
    this.angulo = { x: 0.5, y: 0 };
    this.puntos3d = new Float32Array(1024 * 3);
    this.tunel = VP.crearTunel(14);
    this.giroNuevo = 0; // giro del espectro circular y del caleidoscopio
    this.restoCascada = 0;

    const ctx = motor.ctx;
    this.analizador = ctx.createAnalyser();
    this.analizador.fftSize = 4096;
    this.analizador.smoothingTimeConstant = 0.72;
    this.analizador.minDecibels = -92;
    this.analizador.maxDecibels = -18;
    motor.salida.connect(this.analizador);
    const split = ctx.createChannelSplitter(2);
    motor.salida.connect(split);
    this.anI = ctx.createAnalyser();
    this.anD = ctx.createAnalyser();
    this.anI.fftSize = this.anD.fftSize = 1024;
    split.connect(this.anI, 0);
    split.connect(this.anD, 1);
    this.frec = new Uint8Array(this.analizador.frequencyBinCount);
    this.ondaI = new Float32Array(1024);
    this.ondaD = new Float32Array(1024);

    this.redimensionar();
    const self = this;
    window.addEventListener('resize', function () {
      self.redimensionar();
    });
  }

  Visualizador.MODOS = MODOS;
  Visualizador.NOMBRES_MODOS = NOMBRES_MODOS;

  Visualizador.prototype.redimensionar = function () {
    const dpr = Math.min(2, window.devicePixelRatio || 1);
    this.canvas.width = Math.floor(this.canvas.clientWidth * dpr) || 800;
    this.canvas.height = Math.floor(this.canvas.clientHeight * dpr) || 450;
    this.barras = null;
    if (this.gl) this.crearTexturas();
  };

  Visualizador.prototype.ponerModo = function (modo) {
    if (MODOS.indexOf(modo) < 0) return;
    this.modo = modo;
    this.borrarPendiente = true; // el lienzo se borra al cambiar, para que no queden restos de la visualización anterior
    // un canvas no puede tener contexto 2D y WebGL a la vez: si hay que cambiar, se reemplaza
    if (modo === 'milkdrop' && !this.sinGl) {
      if (!this.gl) {
        if (this.c2d) this.reemplazarCanvas();
        this.iniciarGl();
      }
    } else if (this.gl) {
      this.reemplazarCanvas();
    }
  };

  Visualizador.prototype.reemplazarCanvas = function () {
    const nuevo = this.canvas.cloneNode(false);
    this.canvas.parentNode.replaceChild(nuevo, this.canvas);
    this.canvas = nuevo;
    this.gl = null;
    this.texs = null; // eran del contexto anterior
    this.c2d = null;
    this.redimensionar();
    if (this.alReemplazar) this.alReemplazar(nuevo);
  };

  Visualizador.prototype.siguienteModo = function () {
    this.ponerModo(MODOS[(MODOS.indexOf(this.modo) + 1) % MODOS.length]);
    return this.modo;
  };

  /** Con true, las visualizaciones se mueven menos: sin latidos de brillo ni zoom, más lentas y sin anillos de partículas. */
  Visualizador.prototype.ponerMovimientoReducido = function (reducido) {
    this.movimientoReducido = !!reducido;
  };

  /** Los ajustes de fábrica y los del usuario. */
  Visualizador.prototype.listaPresets = function () {
    return PRESETS.concat(this.presetsUsuario);
  };

  /** Pasa a otro ajuste que vaya con el estilo de la música (si no están fijos). Devuelve su nombre. */
  Visualizador.prototype.siguientePreset = function () {
    if (this.fijo) return this.presetObjetivo.nombre;
    const p = VP.paraEstilo(this.info ? this.info.estilo : null, Math.random, this.presetObjetivo.nombre, this.listaPresets());
    this.presetObjetivo = p;
    this.indicePreset = this.listaPresets().indexOf(p);
    this.cambioPreset = performance.now();
    if (this.alCambiarPreset) this.alCambiarPreset(p);
    return p.nombre;
  };

  /** Pone un ajuste ya (sin pasar de a poco). Con fijar, no cambia solo hasta que se suelte. */
  Visualizador.prototype.ponerPreset = function (p, fijar) {
    const v = VP.validar(p);
    if (!v) return null;
    this.presetObjetivo = v;
    Object.assign(this.presetActual, v);
    this.fijo = !!fijar;
    this.cambioPreset = performance.now();
    return v;
  };

  /** Cambia un parámetro del ajuste en uso, de inmediato. */
  Visualizador.prototype.editarPreset = function (clave, valor) {
    const nuevo = Object.assign({}, this.presetObjetivo);
    nuevo[clave] = Number(valor);
    return this.ponerPreset(nuevo, this.fijo);
  };

  Visualizador.prototype.presetEnUso = function () {
    return Object.assign({}, this.presetObjetivo);
  };

  /** Cada nota tocada (con su tiempo de audio) alimenta la lluvia de notas. */
  Visualizador.prototype.nota = function (ev, t) {
    this.notas.push({ nota: ev.nota, voz: ev.voz, t: t, dur: ev.dur, vel: ev.vel, canal: ev.canal });
    if (this.notas.length > 1500) this.notas.splice(0, 500);
  };

  Visualizador.prototype.alInfo = function (info) {
    const cambioSeccion = !this.info || info.seccion !== this.info.seccion;
    this.info = info;
    // el color sigue al estilo de la música; los ajustes de la MilkDrop, al cambiar de sección
    this.matizObjetivo = VP.matizDeEstilo(info.estilo);
    if (cambioSeccion) this.siguientePreset();
  };

  Visualizador.prototype.iniciar = function () {
    if (this.activo) return;
    this.activo = true;
    const self = this;
    function cuadro() {
      if (!self.activo) return;
      self.dibujar();
      requestAnimationFrame(cuadro);
    }
    requestAnimationFrame(cuadro);
  };

  Visualizador.prototype.detener = function () {
    this.activo = false;
  };

  /** El contexto 2D del lienzo y su ancho y alto en píxeles, para dibujar un cuadro. */
  Visualizador.prototype.lienzo = function () {
    return { c: this.c2d, W: this.canvas.width, H: this.canvas.height };
  };

  /** Segundos desde el cuadro anterior; 0,1 como mucho, por si la pestaña estuvo parada. */
  Visualizador.prototype.pasoDeTiempo = function () {
    const ya = performance.now();
    const dt = Math.min(0.1, (ya - this.ultimoCuadro) / 1000);
    this.ultimoCuadro = ya;
    return dt;
  };

  /** Un Float32Array de `n` valores guardado con esa clave; se rehace solo si cambia el tamaño. */
  Visualizador.prototype.arregloDe = function (clave, n) {
    if (!this[clave] || this[clave].length !== n) this[clave] = new Float32Array(n);
    return this[clave];
  };

  /** Deja una estela: borra una parte (`alfa`) de lo ya dibujado, hacia transparente. */
  Visualizador.prototype.desvanecer = function (alfa) {
    const c = this.c2d;
    c.globalCompositeOperation = 'destination-out';
    c.fillStyle = 'rgba(0,0,0,' + alfa + ')';
    c.fillRect(0, 0, this.canvas.width, this.canvas.height);
  };

  Visualizador.prototype.leerAudio = function () {
    this.analizador.getByteFrequencyData(this.frec);
    this.anI.getFloatTimeDomainData(this.ondaI);
    this.anD.getFloatTimeDomainData(this.ondaD);
    // energía de graves (hasta ~150 Hz) para el pulso
    const binHz = this.motor.ctx.sampleRate / this.analizador.fftSize;
    const hasta = Math.max(2, Math.floor(150 / binHz));
    let e = 0;
    for (let i = 1; i < hasta; i++) e += this.frec[i];
    e /= hasta * 255;
    this.energia = e;
    if (e > this.energiaMedia * 1.25 && e > 0.25 && this.pulso < 0.3) this.pulso = 1;
    this.energiaMedia = this.energiaMedia * 0.96 + e * 0.04;
    this.pulso *= 0.9;
    let total = 0;
    for (let i = 0; i < this.frec.length; i += 4) total += this.frec[i];
    // con menos movimiento, el latido del bombo se queda en un cuarto: sin zoom ni brillo que pulsen
    if (this.movimientoReducido) this.pulso *= 0.25;
    this.volumen = total / (this.frec.length / 4) / 255;
  };

  Visualizador.prototype.dibujar = function () {
    this.leerAudio();
    // el color se acerca de a poco al del estilo (por el camino más corto)
    this.matiz = (this.matiz + VP.difMatiz(this.matiz, this.matizObjetivo) * 0.02 + 360) % 360;
    this.deriva = (this.deriva + 0.05 + this.pulso * 1.5) % 360;
    if (this.modo === 'milkdrop') {
      if (this.gl) this.dibujarGl();
      else this.dibujarMilkdrop2d();
      return;
    }
    if (!this.c2d) this.c2d = this.canvas.getContext('2d');
    if (!this.c2d) return;
    if (this.borrarPendiente) {
      this.c2d.globalCompositeOperation = 'source-over';
      this.c2d.clearRect(0, 0, this.canvas.width, this.canvas.height);
      this.borrarPendiente = false;
    }
    this[METODO_DE_MODO[this.modo] || 'dibujarOsciloscopio']();
  };

  // El dibujo de cada visualización vive en módulos por tema, que se enchufan al prototipo.
  Object.assign(
    Visualizador.prototype,
    raiz.VisualAnalizador.metodos,
    raiz.VisualNotas.metodos,
    raiz.VisualRadial.metodos,
    raiz.Visual3d.metodos,
    raiz.VisualMilkdrop.metodos,
    raiz.VisualMilkdropGl.metodos
  );

  raiz.Visualizador = Visualizador;
})(typeof globalThis !== 'undefined' ? globalThis : this);
