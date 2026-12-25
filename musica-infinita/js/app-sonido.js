/*
 * El sonido: SoundFont, generador, arranque del audio, planificación por bloques y paso entre secciones.
 *
 * Solo navegador. Parte de la aplicación (ver app.js): se carga antes de app.js.
 */
(function () {
  'use strict';

  const AppMusica = window.AppMusica;
  const { $, estado } = AppMusica;

  const T = window.Teoria;
  const G = window.Generador;
  const SF = window.SoundFont;
  const S = window.Sintetizador;
  const V = window.Visualizador;
  const P = window.Planificador;
  const BD = window.Almacen.BD;

  function usarSoundFont(bytes, nombre, guardar) {
    let sf;
    try {
      sf = SF.leer(bytes);
    } catch (e) {
      AppMusica.avisar('No se pudo leer la SoundFont: ' + e.message);
      return;
    }
    estado.sf = sf;
    estado.sfNombre = nombre;
    if (estado.motor) estado.motor.ponerSoundFont(sf);
    const n = sf.presets.size;
    $('estado-sf').textContent = 'SoundFont: ' + (sf.info.nombre || nombre) + ' (' + n + ' instrumentos).';
    $('quitar-sf2').hidden = false;
    if (guardar) {
      BD.escribir('soundfont', { nombre: nombre, bytes: bytes.buffer.slice(bytes.byteOffset, bytes.byteOffset + bytes.byteLength) })
        .then(function () { AppMusica.avisar('SoundFont guardada en el navegador: la próxima vez ya estará.'); })
        .catch(function () { AppMusica.avisar('SoundFont cargada (no cupo en el almacenamiento: habrá que cargarla otra vez la próxima).'); });
    }
  }

  function quitarSoundFont() {
    estado.sf = null;
    if (estado.motor) estado.motor.ponerSoundFont(null);
    $('estado-sf').textContent = 'Instrumentos propios (sintetizados).';
    $('quitar-sf2').hidden = true;
    BD.borrar('soundfont').catch(function () {});
  }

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
    requestAnimationFrame(mostrarInfos);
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

  function mostrarInfos() {
    if (estado.ctx) {
      const ahora = estado.ctx.currentTime;
      while (estado.infos.length && estado.infos[0].t <= ahora) {
        const i = estado.infos.shift().info;
        pintarInfo(i);
        estado.vis.alInfo(i);
        if (estado.alInfo) estado.alInfo(i);
      }
      if (estado.alTick) estado.alTick(ahora);
      // con «auto», otra visualización cada minuto
      const ya = performance.now();
      if (!estado.ultimoCambioVisual) estado.ultimoCambioVisual = ya;
      if (estado.ajustes.autoVisual && !menosMovimiento() && estado.tocando && ya - estado.ultimoCambioVisual > 60000) {
        estado.ultimoCambioVisual = ya;
        AppMusica.cambiarVisual(estado.vis.siguienteModo());
      }
    }
    requestAnimationFrame(mostrarInfos);
  }

  function pintarInfo(i) {
    const titulo = i.material === 'cita' ? '♪ ' + i.cancion + ' — frase ' + i.frase + (i.variado ? ' (variada)' : '') : '♪ Frase libre, al estilo de tus canciones';
    $('titulo').textContent = titulo;
    $('detalle').textContent = i.estilo + ' · ' + i.tonalidad + ' · ' + i.compas + ' · ' + Math.round(i.bpm) + ' bpm' + (i.contra ? ' · contramelodía' : '') + ' · sección ' + i.seccion + ' · semilla ' + estado.semillaSesion;
    $('acordes').textContent = i.acordes.join('  ');
    if ('mediaSession' in navigator) {
      try {
        navigator.mediaSession.metadata = new window.MediaMetadata({ title: i.material === 'cita' ? i.cancion : 'Frase libre', artist: 'Música infinita · ' + i.estilo, album: i.tonalidad });
      } catch (e) { /* sin metadatos */ }
    }
  }

  async function alternar() {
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
    usarSoundFont: usarSoundFont,
    quitarSoundFont: quitarSoundFont,
    semillaActual: semillaActual,
    crearGenerador: crearGenerador,
    actualizarGenerador: actualizarGenerador,
    iniciarAudio: iniciarAudio,
    programar: programar,
    mostrarInfos: mostrarInfos,
    pintarInfo: pintarInfo,
    alternar: alternar,
    siguienteSeccion: siguienteSeccion,
    tocarMidi: tocarMidi,
    volverAInfinito: volverAInfinito,
    menosMovimiento: menosMovimiento,
    reiniciarConSemilla: reiniciarConSemilla,
  });
})();
