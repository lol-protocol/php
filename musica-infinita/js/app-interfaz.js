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

  /** Rellena un selector con una opción por elemento de `pares` ([valor, texto]) y lo deja en `valor`. */
  function llenarSelector(sel, pares, valor) {
    for (const [v, texto] of pares) {
      const o = document.createElement('option');
      o.value = v;
      o.textContent = texto;
      sel.append(o);
    }
    sel.value = valor;
  }

  function ligarEstilo() {
    const sel = $('estilo');
    const pares = [['auto', 'Automático (cambia solo)']].concat(Object.keys(G.ESTILOS).map(function (k) { return [k, G.ESTILOS[k].nombre]; }));
    llenarSelector(sel, pares, estado.ajustes.estilo);
    sel.addEventListener('change', function () {
      estado.ajustes.estilo = sel.value;
      guardarAjustes();
      if (estado.gen) {
        estado.gen.configurar({ estilo: sel.value });
        AppMusica.siguienteSeccion();
      }
    });
  }

  function ligarModoVisual() {
    const mv = $('modo-visual');
    llenarSelector(mv, V.MODOS.map(function (m) { return [m, V.NOMBRES_MODOS[m]]; }), estado.ajustes.modoVisual);
    mv.addEventListener('change', function () {
      if (estado.vis) estado.vis.ponerModo(mv.value);
      AppMusica.cambiarVisual(mv.value);
    });
  }

  function ligarMovimiento() {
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
  }

  const pct = function (x) { return Math.round(x * 100) + ' %'; };

  /** Un rango que le pasa su valor al generador, si ya hay uno. */
  const alGenerador = function (clave) {
    return function (v) { if (estado.gen) estado.gen.configurar({ [clave]: v }); };
  };

  // [id (que es también la clave del ajuste), qué hace al cambiar, cómo se muestra]
  const RANGOS = [
    ['fidelidad', alGenerador('fidelidad'), pct],
    ['variacion', alGenerador('variacion'), pct],
    ['colorModal', alGenerador('colorModal'), pct],
    ['contra', alGenerador('contra'), pct],
    ['cambiosCompas', alGenerador('cambiosCompas'), pct],
    ['tempo', alGenerador('tempo'), function (x) { return '×' + x.toFixed(2); }],
    ['volumen', function (v) { estado.silenciado = false; if (estado.motor) estado.motor.ponerVolumen(v); }],
    ['reverb', function (v) { if (estado.motor) estado.motor.ponerReverb(v); }],
  ];

  function ligarRangos() {
    for (const [id, alCambiar, formato] of RANGOS) AppMusica.enlazarRango(id, id, alCambiar, formato);
  }

  function ligarCampos() {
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
  }

  function ligarBotones() {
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
    for (const id of ['archivo-midi', 'carpeta-midi', 'archivo-sf2']) {
      $(id).addEventListener('change', function (e) { AppMusica.cargarArchivos(Array.from(e.target.files)); e.target.value = ''; });
    }
    $('quitar-sf2').addEventListener('click', AppMusica.quitarSoundFont);
    $('todos').addEventListener('click', function () { AppMusica.marcarTodas(true); });
    $('ninguno').addEventListener('click', function () { AppMusica.marcarTodas(false); });
  }

  function ligarArrastre() {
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
  }

  /** Teclado, como en Winamp: una tecla, una acción. No se mete con lo que se escribe en un campo. */
  function alPulsarTecla(e) {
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
  }

  /** El panel y la pantallita se esconden solos al no mover el ratón. */
  function ligarPanelQuieto() {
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
  }

  /** Los controles de medios del sistema (teclas multimedia, pantalla de bloqueo). */
  function ligarControlesDelSistema() {
    if (!('mediaSession' in navigator)) return;
    try {
      navigator.mediaSession.setActionHandler('play', function () { if (!estado.tocando) AppMusica.alternar(); });
      navigator.mediaSession.setActionHandler('pause', function () { if (estado.tocando) AppMusica.alternar(); });
      navigator.mediaSession.setActionHandler('nexttrack', AppMusica.siguienteSeccion);
    } catch (e) { /* sin controles del sistema */ }
  }

  function crearPanelSesiones() {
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
  }

  function iniciarInterfaz() {
    exportador = window.Exportador.crear({ estado: estado, $: $, avisar: AppMusica.avisar, alternar: AppMusica.alternar, iniciarAudio: AppMusica.iniciarAudio, crearGenerador: AppMusica.crearGenerador, semillaActual: AppMusica.semillaActual, descargar: AppMusica.descargar });
    cargarAjustes();
    estado.pistas = window.Almacen.cargarPistas();
    ligarEstilo();
    ligarModoVisual();
    ligarMovimiento();
    ligarRangos();
    ligarCampos();
    ligarBotones();
    ligarArrastre();
    window.addEventListener('keydown', alPulsarTecla);
    ligarPanelQuieto();
    ligarControlesDelSistema();
    crearPanelSesiones();
    AppMusica.cargarBiblioteca();
  }

  function exportarAudio() { return exportador.exportarAudio.apply(null, arguments); }

  Object.assign(AppMusica, {
    exportarAudio: exportarAudio,
    iniciarInterfaz: iniciarInterfaz,
  });
})();
