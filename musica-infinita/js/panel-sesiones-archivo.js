/*
 * Exportar e importar la sesión desde el panel.
 *
 * Solo navegador. Parte del panel de sesiones (ver panel-sesiones.js): se carga antes de él.
 */
(function (raiz) {
  'use strict';

  const S = raiz.Sesiones;
  const Almacen = raiz.Almacen;
  const VP = raiz.VisualPuro;
  const P = raiz.Planificador;

  function montar(espacio) {
    const { app, $, estado, datos, opciones, guardar } = espacio;

    /** Los ajustes propios de la MilkDrop: los del visualizador si ya arrancó; si no, los guardados. */
    function presetsPropios() {
      return estado.vis ? estado.vis.presetsUsuario : VP.validarPropios(Almacen.cargarPresets());
    }

    $('ses-exportar').addEventListener('click', function () {
      const presets = presetsPropios();
      const incluir = $('ses-incluir-midi').checked;
      const json = S.exportarSesion({
        ajustes: app.ajustesApp(),
        favoritos: datos.favoritos,
        listas: datos.listas,
        presets: presets,
        canciones: estado.canciones.map(function (c) { return { id: c.id, nombre: c.nombre, activo: c.activo, bytes: c.bytes }; }),
        incluirMidi: incluir,
        estilos: app.estilos,
        modos: app.modos,
      });
      app.descargar(new Blob([json], { type: 'application/json' }), P.nombreArchivo('json', 'sesion'));
      app.avisar('Sesión exportada: ' + datos.favoritos.length + ' favoritos, ' + datos.listas.length + ' listas' + (incluir ? ', con tus MIDI' : '') + '.');
    });

    $('ses-importar').addEventListener('change', async function (e) {
      const f = e.target.files[0];
      e.target.value = '';
      if (!f) return;
      try {
        const r = S.importarSesion(await f.text(), opciones);
        const presetsActuales = presetsPropios();
        const u = S.fusionar({ favoritos: datos.favoritos, listas: datos.listas, presets: presetsActuales }, { favoritos: r.favoritos, listas: r.listas, presets: r.presets });
        datos.favoritos = u.favoritos;
        datos.listas = u.listas;
        guardar();
        // ajustes de la MilkDrop
        Almacen.guardarPresets(u.presets);
        if (estado.vis) {
          estado.vis.presetsUsuario = u.presets;
          if (estado.panelVisual) estado.panelVisual.actualizar();
        }
        // MIDI que venían en el archivo, y cuáles están en uso
        let nuevos = 0;
        for (const c of r.canciones) if (c.bytes && (await app.agregarMidiImportado(c))) nuevos++;
        let marcadas = 0;
        for (const c of r.canciones) {
          const propia = estado.canciones.find(function (x) { return x.id === c.id && x.analisis; });
          if (propia && propia.activo !== c.activo) {
            propia.activo = c.activo;
            marcadas++;
          }
        }
        if (marcadas || nuevos) app.refrescarBiblioteca();
        if ($('ses-aplicar-ajustes').checked) app.aplicarAjustesApp(r.ajustes);
        espacio.pintarTodo();
        const partes = [u.resumen.favoritosNuevos + ' favoritos nuevos' + (u.resumen.favoritosRepetidos ? ' (' + u.resumen.favoritosRepetidos + ' ya estaban)' : ''), u.resumen.listasNuevas + ' listas', u.resumen.presetsNuevos + ' ajustes de la MilkDrop'];
        if (nuevos) partes.push(nuevos + ' MIDI');
        app.avisar('Sesión importada: ' + partes.join(', ') + '.' + (r.avisos.length ? ' ' + r.avisos.join('; ') + '.' : ''));
      } catch (err) {
        app.avisar('No se pudo importar: ' + err.message);
      }
    });
  }

  raiz.PanelSesionesArchivo = { montar: montar };
})(window);
