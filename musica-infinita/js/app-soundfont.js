/*
 * La SoundFont: cargarla (y guardarla en el navegador) o volver a los instrumentos propios.
 *
 * Solo navegador. Parte de la aplicación (ver app.js): se carga antes de app.js.
 */
(function () {
  'use strict';

  const AppMusica = window.AppMusica;
  const { $, estado } = AppMusica;

  const SF = window.SoundFont;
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
      BD.escribir('soundfont', { nombre: nombre, bytes: window.Comun.copiaBuffer(bytes) })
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

  Object.assign(AppMusica, {
    usarSoundFont: usarSoundFont,
    quitarSoundFont: quitarSoundFont,
  });
})();
