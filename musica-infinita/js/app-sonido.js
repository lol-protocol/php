/*
 * El sonido: generador, arranque del audio, planificación por bloques y paso entre secciones.
 *
 * Solo navegador. Parte de la aplicación (ver app.js): se carga antes de app.js.
 */
(function () {
  'use strict';

  const AppMusica = window.AppMusica;
  const { $, estado } = AppMusica;

  const T = window.Teoria;
  const G = window.Generador;
  const S = window.Sintetizador;
  const V = window.Visualizador;
  const P = window.Planificador;

  function semillaActual() {
    const s = estado.ajustes.semilla.trim();
    return s ? s : String(Math.floor(Math.random() * 1e9));
  }

  function crearGenerador(semilla, inicio) {
    const a = estado.ajustes;
    return new G.Generador({
      canciones: AppMusica.cancionesActivas(),
      semilla: semilla,
      fidelidad: Number(a.fidelidad),
      variacion: Number(a.variacion),
      colorModal: Number(a.colorModal),
      contra: Number(a.contra),
      cambiosCompas: Number(a.cambiosCompas),
      estilo: a.estilo,
      tempo: Number(a.tempo),
      inicio: inicio || 0,
    });
  }

  function actualizarGenerador() {
    if (estado.gen) estado.gen.configurar({ canciones: AppMusica.cancionesActivas() });
  }

  async function iniciarAudio() {
    if (estado.ctx) return;
    const Ctx = window.AudioContext || window.webkitAudioContext;
    estado.ctx = new Ctx({ latencyHint: 'playback' });
    estado.motor = new S.Motor(estado.ctx, { volumen: Number(estado.ajustes.volumen) });
    if (estado.sf) estado.motor.ponerSoundFont(estado.sf);
    estado.motor.ponerReverb(Number(estado.ajustes.reverb));
    estado.vis = new V($('lienzo'), estado.motor);
    estado.vis.alReemplazar = function (nuevo) { nuevo.id = 'lienzo'; };
    estado.vis.ponerModo(estado.ajustes.modoVisual);
    if (estado.vis.modo !== estado.ajustes.modoVisual) estado.vis.ponerModo('milkdrop');
    estado.motor.alTocar = function (ev, t) { estado.vis.nota(ev, t); };
    estado.vis.ponerMovimientoReducido(menosMovimiento());
    estado.vis.iniciar();
    estado.panelVisual = window.PanelVisual.crear({ $: $, avisar: AppMusica.avisar, descargar: AppMusica.descargar }, estado.vis);
    estado.semillaSesion = semillaActual();
    estado.gen = crearGenerador(estado.semillaSesion);
    estado.base = estado.ctx.currentTime + 0.15;
    estado.reloj = setInterval(programar, 100);
    requestAnimationFrame(AppMusica.mostrarInfos);
  }

  function programar() {
    const ctx = estado.ctx;
    if (!ctx || ctx.state !== 'running') return;
    const ahora = ctx.currentTime;
    if (estado.modo === 'midi') {
      const cola = estado.colaMidi;
      while (cola.i < cola.eventos.length && cola.eventos[cola.i].t < ahora + P.adelanto(document.hidden)) {
        const ev = cola.eventos[cola.i++];
        if (ev.t >= ahora - 0.05) estado.motor.tocar(ev, Math.max(ahora, ev.t));
      }
      if (cola.i >= cola.eventos.length && ahora > cola.fin && !cola.cerrada) {
        cola.cerrada = true; // una sola vez, aunque quien sigue (una lista) tarde en arrancar
        volverAInfinito();
      }
      return;
    }
    // con la pestaña oculta el navegador espacia los temporizadores: se programa más por delante
    const adelanto = P.adelanto(document.hidden);
    const evs = estado.gen.eventosHasta(ahora - estado.base + adelanto);
    estado.motor.precalentar(evs);
    for (const ev of evs) {
      const t = estado.base + ev.t;
      if (ev.tipo === 'info') {
        estado.infos.push({ t: t, info: ev });
        estado.motor.ponerTempo(ev.bpm, t);
        continue;
      }
      if (t < ahora - 0.05) continue; // atrasado (pestaña dormida): se salta
      estado.motor.tocar(ev, Math.max(ahora, t));
    }
  }

  // Las pulsaciones de reproducir/pausar (el botón, la barra espaciadora que se repite) se atienden de una en
  // una: si dos corrieran a la vez, las dos verían el mismo estado, harían lo mismo y la persona quedaría con
  // el contrario de lo que pidió.
  let colaAlternar = Promise.resolve();

  function alternar() {
    const hecho = colaAlternar.then(alternarUna);
    colaAlternar = hecho.catch(function () { /* el error le llega a quien llamó; la cola sigue */ });
    return hecho;
  }

  async function alternarUna() {
    await iniciarAudio();
    const ctx = estado.ctx;
    if (estado.tocando) {
      await ctx.suspend();
      estado.tocando = false;
    } else {
      await ctx.resume();
      estado.tocando = true;
    }
    $('play').textContent = estado.tocando ? '⏸' : '▶';
    if ('mediaSession' in navigator) navigator.mediaSession.playbackState = estado.tocando ? 'playing' : 'paused';
  }

  function siguienteSeccion() {
    if (!estado.ctx) return;
    if (estado.modo === 'midi') {
      volverAInfinito();
      return;
    }
    estado.motor.silenciar();
    estado.infos = [];
    const t = estado.ctx.currentTime - estado.base + 0.12;
    estado.gen.saltar(t);
  }

  async function tocarMidi(c) {
    if (!estado.ctx) await iniciarAudio();
    if (!estado.tocando) await alternar();
    estado.motor.silenciar();
    estado.infos = [];
    estado.modo = 'midi';
    estado.midiActual = c;
    estado.motor.modoMidi(true);
    const t0 = estado.ctx.currentTime + 0.15;
    const eventos = G.eventosDeMidi(c.midi, t0);
    estado.colaMidi = { eventos: eventos, i: 0, fin: t0 + c.midi.duracion + 1 };
    $('titulo').textContent = '♪ ' + c.nombre + ' (tal cual)';
    $('detalle').textContent = c.analisis ? T.nombreTonalidad(c.analisis.tonica, c.analisis.modo) + ' · ' + c.analisis.bpm + ' bpm · al terminar sigue la música infinita' : 'al terminar sigue la música infinita';
    $('acordes').textContent = '';
    AppMusica.pintarLista();
  }

  /** Sale del modo «tal cual» (un MIDI sonando) y vuelve a la música infinita. */
  function dejarModoMidi() {
    estado.motor.modoMidi(false);
    estado.modo = 'infinito';
    estado.midiActual = null;
  }

  function volverAInfinito() {
    // una lista de reproducción que está tocando este MIDI sigue con su siguiente elemento
    if (estado.alTerminarMidi && estado.alTerminarMidi()) return;
    estado.motor.silenciar();
    dejarModoMidi();
    estado.gen.saltar(estado.ctx.currentTime - estado.base + 0.12);
    AppMusica.pintarLista();
  }

  /** ¿Menos movimiento en las visualizaciones? Lo que la persona eligió; si no eligió, lo que pide el sistema. */
  function menosMovimiento() {
    const a = estado.ajustes.movimientoReducido;
    if (typeof a === 'boolean') return a;
    return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  }

  /** Empieza de nuevo desde el principio con esa semilla (y sale del modo «tal cual» si estaba). */
  function reiniciarConSemilla(semilla) {
    estado.motor.silenciar();
    if (estado.modo === 'midi') dejarModoMidi();
    estado.infos = [];
    estado.semillaSesion = semilla;
    estado.gen = crearGenerador(semilla);
    estado.base = estado.ctx.currentTime + 0.15;
    AppMusica.pintarLista();
  }

  Object.assign(AppMusica, {
    semillaActual: semillaActual,
    crearGenerador: crearGenerador,
    actualizarGenerador: actualizarGenerador,
    iniciarAudio: iniciarAudio,
    programar: programar,
    alternar: alternar,
    siguienteSeccion: siguienteSeccion,
    tocarMidi: tocarMidi,
    volverAInfinito: volverAInfinito,
    menosMovimiento: menosMovimiento,
    reiniciarConSemilla: reiniciarConSemilla,
  });
})();
