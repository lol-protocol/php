/*
 * Panel de ajustes de la MilkDrop: guardar, borrar, exportar e importar los ajustes propios.
 *
 * Solo navegador. Parte del panel (ver panel-visual.js): se carga antes de él.
 */
(function (raiz) {
  'use strict';

  const VP = raiz.VisualPuro;
  const Almacen = raiz.Almacen;

  function montar(espacio) {
    const { app, $, vis } = espacio;
    const llenarLista = espacio.llenarLista;

    // Guarda los ajustes propios y avisa con `mensaje`; sin espacio en el navegador, el cambio vale en
    // esta sesión pero no vuelve al recargar, y el aviso lo dice (un aviso tapa al anterior: va uno solo).
    function guardarPropios(mensaje) {
      app.avisar(Almacen.guardarPresets(vis.presetsUsuario) ? mensaje : mensaje + ' No se pudo guardar en el navegador (¿sin espacio?): no volverá al recargar.');
    }

    $('preset-guardar').addEventListener('click', function () {
      const nombre = (raiz.prompt('Nombre del ajuste:', vis.presetEnUso().nombre) || '').trim();
      if (!nombre) return;
      const valido = VP.validar(Object.assign(vis.presetEnUso(), { nombre: nombre }));
      if (!valido) return;
      const p = VP.comoPropio(valido);
      vis.presetsUsuario = VP.agregarPropio(vis.presetsUsuario, p);
      vis.ponerPreset(p, vis.fijo);
      llenarLista();
      guardarPropios('Ajuste «' + p.nombre + '» guardado.');
    });

    $('preset-borrar').addEventListener('click', function () {
      const p = vis.presetEnUso();
      if (!vis.presetsUsuario.some(function (x) { return x.nombre === p.nombre; })) {
        app.avisar('Los ajustes de fábrica no se borran.');
        return;
      }
      vis.presetsUsuario = VP.sinPropio(vis.presetsUsuario, p.nombre);
      vis.ponerPreset(VP.PRESETS[0], vis.fijo);
      llenarLista();
      guardarPropios('Ajuste «' + p.nombre + '» borrado.');
    });

    $('preset-exportar').addEventListener('click', function () {
      const lista = vis.presetsUsuario.length ? vis.presetsUsuario : [vis.presetEnUso()];
      app.descargar(new Blob([VP.serializar(lista)], { type: 'application/json' }), 'musica-infinita-ajustes.json');
    });

    $('preset-importar').addEventListener('change', async function (e) {
      const f = e.target.files[0];
      e.target.value = '';
      if (!f) return;
      try {
        const r = VP.importar(await f.text());
        for (const p of r.presets) vis.presetsUsuario = VP.agregarPropio(vis.presetsUsuario, p);
        llenarLista();
        guardarPropios(r.presets.length + ' ajustes importados' + (r.rechazados ? ', ' + r.rechazados + ' descartados por inválidos' : '') + '.');
      } catch (err) {
        app.avisar('No se pudo importar: ' + err.message);
      }
    });
  }

  raiz.PanelVisualAcciones = { montar: montar };
})(window);
