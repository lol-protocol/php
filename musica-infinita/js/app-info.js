/*
 * Lo que se ve de lo que suena: título, detalle y acordes de cada sección, y el cambio de visualización.
 *
 * Solo navegador. Parte de la aplicación (ver app.js): se carga antes de app.js.
 */
(function () {
  'use strict';

  const AppMusica = window.AppMusica;
  const { $, estado } = AppMusica;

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
      if (estado.ajustes.autoVisual && !AppMusica.menosMovimiento() && estado.tocando && ya - estado.ultimoCambioVisual > 60000) {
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

  Object.assign(AppMusica, {
    mostrarInfos: mostrarInfos,
    pintarInfo: pintarInfo,
  });
})();
