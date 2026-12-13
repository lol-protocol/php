/*
 * La interfaz: engancha los controles, el teclado y el arrastre de archivos, y arranca la grabación y la exportación.
 *
 * Solo navegador. Parte de la aplicación (ver app.js): se carga antes de app.js.
 */
(function () {
  'use strict';

  const AppMusica = window.AppMusica;
  const { $, estado, guardarAjustes, cargarAjustes } = AppMusica;

  const G = window.Generador;
  const V = window.Visualizador;

  let exportador = null;

  const alternarGrabacion = function () { return exportador.alternarGrabacion(); };

  const exportar = function () { return exportador.exportar(); };

  function iniciarInterfaz() {
    exportador = window.Exportador.crear({ estado: estado, $: $, avisar: AppMusica.avisar, alternar: AppMusica.alternar, iniciarAudio: AppMusica.iniciarAudio, crearGenerador: AppMusica.crearGenerador, semillaActual: AppMusica.semillaActual, descargar: AppMusica.descargar });
    cargarAjustes();
    estado.pistas = window.Almacen.cargarPistas();
    const sel = $('estilo');
    const auto = document.createElement('option');
    auto.value = 'auto';
    auto.textContent = 'Automático (cambia solo)';
    sel.append(auto);
    for (const k in G.ESTILOS) {
      const o = document.createElement('option');
      o.value = k;
      o.textContent = G.ESTILOS[k].nombre;
      sel.append(o);
    }
    sel.value = estado.ajustes.estilo;
    sel.addEventListener('change', function () {
      estado.ajustes.estilo = sel.value;
      guardarAjustes();
      if (estado.gen) {
        estado.gen.configurar({ estilo: sel.value });
        AppMusica.siguienteSeccion();
      }
    });

    const mv = $('modo-visual');
    for (const m of V.MODOS) {
      const o = document.createElement('option');
      o.value = m;
      o.textContent = V.NOMBRES_MODOS[m];
      mv.append(o);
    }
    mv.value = estado.ajustes.modoVisual;
    mv.addEventListener('change', function () {
      if (estado.vis) estado.vis.ponerModo(mv.value);
      AppMusica.cambiarVisual(mv.value);
    });
    // «menos movimiento»: sigue la preferencia del sistema mientras la persona no elija otra cosa
    $('movimiento-reducido').checked = AppMusica.menosMovimiento();
    $('movimiento-reducido').addEventListener('change', function (e) {
      estado.ajustes.movimientoReducido = e.target.checked;
      guardarAjustes();
      if (estado.vis) estado.vis.ponerMovimientoReducido(e.target.checked);
    });
    if (window.matchMedia) {
      const pref = window.matchMedia('(prefers-reduced-motion: reduce)');
      const alCambiar = function () {
        if (typeof estado.ajustes.movimientoReducido === 'boolean') return;
        $('movimiento-reducido').checked = AppMusica.menosMovimiento();
        if (estado.vis) estado.vis.ponerMovimientoReducido(AppMusica.menosMovimiento());
      };
      if (pref.addEventListener) pref.addEventListener('change', alCambiar);
    }
    $('auto-visual').checked = !!estado.ajustes.autoVisual;
    $('auto-visual').addEventListener('change', function (e) {
      estado.ajustes.autoVisual = e.target.checked;
      guardarAjustes();
    });

    const pct = function (x) { return Math.round(x * 100) + ' %'; };
    AppMusica.enlazarRango('fidelidad', 'fidelidad', function (v) { if (estado.gen) estado.gen.configurar({ fidelidad: v }); }, pct);
    AppMusica.enlazarRango('variacion', 'variacion', function (v) { if (estado.gen) estado.gen.configurar({ variacion: v }); }, pct);
    AppMusica.enlazarRango('colorModal', 'colorModal', function (v) { if (estado.gen) estado.gen.configurar({ colorModal: v }); }, pct);
    AppMusica.enlazarRango('contra', 'contra', function (v) { if (estado.gen) estado.gen.configurar({ contra: v }); }, pct);
    AppMusica.enlazarRango('cambiosCompas', 'cambiosCompas', function (v) { if (estado.gen) estado.gen.configurar({ cambiosCompas: v }); }, pct);
    AppMusica.enlazarRango('tempo', 'tempo', function (v) { if (estado.gen) estado.gen.configurar({ tempo: v }); }, function (x) { return '×' + x.toFixed(2); });
    AppMusica.enlazarRango('volumen', 'volumen', function (v) { estado.silenciado = false; if (estado.motor) estado.motor.ponerVolumen(v); });
    AppMusica.enlazarRango('reverb', 'reverb', function (v) { if (estado.motor) estado.motor.ponerReverb(v); });

    $('semilla').value = estado.ajustes.semilla;
    $('semilla').addEventListener('change', function (e) {
      estado.ajustes.semilla = e.target.value;
      estado.semillaPersistida = e.target.value;
      guardarAjustes();
      // empezar de nuevo con esa semilla
      if (estado.gen) AppMusica.reiniciarConSemilla(AppMusica.semillaActual());
    });
    $('bits-grabacion').value = estado.ajustes.bits;
    $('bits-grabacion').addEventListener('change', function (e) {
      estado.ajustes.bits = e.target.value;
      guardarAjustes();
    });

    $('empezar').focus();
    $('empezar').addEventListener('click', async function () {
      $('inicio').hidden = true;
      $('aplicacion').inert = false;
      await AppMusica.alternar();
    });
    $('play').addEventListener('click', AppMusica.alternar);
    $('siguiente').addEventListener('click', AppMusica.siguienteSeccion);
    $('pantalla').addEventListener('click', AppMusica.pantallaCompleta);
    $('grabar').addEventListener('click', alternarGrabacion);
    $('exportar').addEventListener('click', exportar);
    $('ver-ajustes').addEventListener('click', function () { $('ajustes').hidden = !$('ajustes').hidden; });
    $('archivo-midi').addEventListener('change', function (e) { AppMusica.cargarArchivos(Array.from(e.target.files)); e.target.value = ''; });
    $('carpeta-midi').addEventListener('change', function (e) { AppMusica.cargarArchivos(Array.from(e.target.files)); e.target.value = ''; });
    $('archivo-sf2').addEventListener('change', function (e) { AppMusica.cargarArchivos(Array.from(e.target.files)); e.target.value = ''; });
    $('quitar-sf2').addEventListener('click', AppMusica.quitarSoundFont);
    $('todos').addEventListener('click', function () { AppMusica.marcarTodas(true); });
    $('ninguno').addEventListener('click', function () { AppMusica.marcarTodas(false); });

    // arrastrar y soltar
    let profundidad = 0;
    window.addEventListener('dragenter', function (e) { e.preventDefault(); profundidad++; document.body.classList.add('arrastrando'); });
    window.addEventListener('dragleave', function () { if (--profundidad <= 0) { profundidad = 0; document.body.classList.remove('arrastrando'); } });
    window.addEventListener('dragover', function (e) { e.preventDefault(); });
    window.addEventListener('drop', function (e) {
      e.preventDefault();
      profundidad = 0;
      document.body.classList.remove('arrastrando');
      AppMusica.cargarArchivos(Array.from(e.dataTransfer.files));
    });

    // teclado (como en Winamp: una tecla, una acción)
    window.addEventListener('keydown', function (e) {
      if (e.target.matches('input[type="text"], input[type="number"], select')) return;
      const k = e.key.toLowerCase();
      if (k === ' ') { e.preventDefault(); AppMusica.alternar(); }
      else if (k === 'n') AppMusica.siguienteSeccion();
      else if (k === 'v' && estado.vis) AppMusica.cambiarVisual(estado.vis.siguienteModo());
      else if (k === 'p' && estado.vis) AppMusica.avisar('Ajuste visual: ' + estado.vis.siguientePreset());
      else if (k === 'f') AppMusica.pantallaCompleta();
      else if (k === 'r') alternarGrabacion();
      else if (k === 'h') AppMusica.ocultarPanel();
      else if (k === 'm') AppMusica.alternarSilencio();
      else if ((k === 'arrowup' || k === 'arrowdown') && !e.target.matches('input[type="range"]')) {
        e.preventDefault();
        AppMusica.cambiarVolumen(k === 'arrowup' ? 0.05 : -0.05);
      } else if (k === '?' || k === '/') AppMusica.avisar(AppMusica.ATAJOS);
    });

    // el panel y la pantallita se esconden solos al no mover el ratón
    let quieto = null;
    const despertar = function () {
      $('panel').classList.remove('oculto');
      $('pantallita').classList.remove('oculto');
      clearTimeout(quieto);
      quieto = setTimeout(function () {
        if (estado.tocando && $('ajustes').hidden && !estado.panelFijo) $('panel').classList.add('oculto');
      }, 4000);
    };
    window.addEventListener('mousemove', despertar);
    window.addEventListener('touchstart', despertar, { passive: true });

    if ('mediaSession' in navigator) {
      try {
        navigator.mediaSession.setActionHandler('play', function () { if (!estado.tocando) AppMusica.alternar(); });
        navigator.mediaSession.setActionHandler('pause', function () { if (estado.tocando) AppMusica.alternar(); });
        navigator.mediaSession.setActionHandler('nexttrack', AppMusica.siguienteSeccion);
      } catch (e) { /* sin controles del sistema */ }
    }

    estado.panelSesiones = window.PanelSesiones.crear({
      estado: estado,
      $: $,
      avisar: AppMusica.avisar,
      descargar: AppMusica.descargar,
      configuracionActual: AppMusica.configuracionActual,
      aplicarConfiguracion: AppMusica.aplicarConfiguracion,
      tocarMidi: AppMusica.tocarMidi,
      volverAInfinito: AppMusica.volverAInfinito,
      ajustesApp: AppMusica.ajustesApp,
      aplicarAjustesApp: AppMusica.aplicarAjustesApp,
      agregarMidiImportado: AppMusica.agregarMidiImportado,
      refrescarBiblioteca: function () { AppMusica.guardarApagados(); AppMusica.pintarLista(); AppMusica.actualizarGenerador(); },
      estilos: Object.keys(G.ESTILOS),
      modos: V.MODOS,
    });
    AppMusica.cargarBiblioteca();
  }

  function exportarAudio() { return exportador.exportarAudio.apply(null, arguments); }

  Object.assign(AppMusica, {
    exportarAudio: exportarAudio,
    iniciarInterfaz: iniciarInterfaz,
  });
})();
