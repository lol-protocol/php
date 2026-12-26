/*
 * Lo que se maneja sin apuntar a un control: teclado, arrastrar archivos, el panel que se esconde y las teclas multimedia.
 *
 * Solo navegador. Parte de la aplicación (ver app.js): se carga antes de app.js.
 */
(function () {
  'use strict';

  const AppMusica = window.AppMusica;
  const { $, estado } = AppMusica;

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

  /**
   * ¿Esta pulsación es para la página o el control que tiene el foco, y no un atajo? Las combinaciones con
   * Ctrl, Cmd o Alt son del navegador (Ctrl+R recarga); en la portada todavía no hay nada que manejar; en un
   * campo se está escribiendo; y el espacio sobre un botón o una casilla es lo que los pulsa con el teclado.
   */
  function noEsAtajo(e, k) {
    if (e.ctrlKey || e.metaKey || e.altKey || !$('inicio').hidden) return true;
    if (e.target.matches('input[type="text"], input[type="number"], select')) return true;
    return k === ' ' && e.target.matches('button, summary, input[type="checkbox"], input[type="file"]');
  }

  /** Teclado, como en Winamp: una tecla, una acción. */
  function alPulsarTecla(e) {
    const k = e.key.toLowerCase();
    if (noEsAtajo(e, k)) return;
    // una tecla mantenida solo se repite para el volumen: lo demás se encendería y apagaría sin parar
    if (e.repeat && k !== 'arrowup' && k !== 'arrowdown') return;
    if (k === ' ') { e.preventDefault(); AppMusica.alternar(); }
    else if (k === 'n') AppMusica.siguienteSeccion();
    else if (k === 'v' && estado.vis) AppMusica.cambiarVisual(estado.vis.siguienteModo());
    else if (k === 'p' && estado.vis) AppMusica.avisar('Ajuste visual: ' + estado.vis.siguientePreset());
    else if (k === 'f') AppMusica.pantallaCompleta();
    else if (k === 'r') AppMusica.alternarGrabacion();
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

  function ligarGestos() {
    ligarArrastre();
    window.addEventListener('keydown', alPulsarTecla);
    ligarPanelQuieto();
    ligarControlesDelSistema();
  }

  Object.assign(AppMusica, {
    ligarGestos: ligarGestos,
  });
})();
