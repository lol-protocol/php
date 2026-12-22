/*
 * Panel de ajustes de la MilkDrop: guardar, borrar, exportar e importar los ajustes propios.
 *
 * Solo navegador. Parte del panel (ver panel-visual.js): se carga antes de él.
 */
(function (raiz) {
  'use strict';

  const VP = raiz.VisualPuro;
  const Al = raiz.Almacen;

  function montar(espacio) {
    const { app, $, vis } = espacio;
    const llenarLista = espacio.llenarLista;

    function guardarPropios() {
      Al.guardarPresets(vis.presetsUsuario);
    }

    $('preset-guardar').addEventListener('click', function () {
      const nombre = (raiz.prompt('Nombre del ajuste:', vis.presetEnUso().nombre) || '').trim();
      if (!nombre) return;
      const p = VP.validar(Object.assign(vis.presetEnUso(), { nombre: nombre }));
      if (!p) return;
      // si ya hay uno propio con ese nombre, se reemplaza; los de fábrica no se pisan
      if (VP.PRESETS.some(function (x) { return x.nombre === p.nombre; })) p.nombre += ' (mío)';
      vis.presetsUsuario = vis.presetsUsuario.filter(function (x) { return x.nombre !== p.nombre; }).concat([p]);
      guardarPropios();
      vis.ponerPreset(p, vis.fijo);
      llenarLista();
      app.avisar('Ajuste «' + p.nombre + '» guardado.');
    });

    $('preset-borrar').addEventListener('click', function () {
      const p = vis.presetEnUso();
      if (!vis.presetsUsuario.some(function (x) { return x.nombre === p.nombre; })) {
        app.avisar('Los ajustes de fábrica no se borran.');
        return;
      }
      vis.presetsUsuario = vis.presetsUsuario.filter(function (x) { return x.nombre !== p.nombre; });
      guardarPropios();
      vis.ponerPreset(VP.PRESETS[0], vis.fijo);
      llenarLista();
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
        for (const p of r.presets) {
          if (VP.PRESETS.some(function (x) { return x.nombre === p.nombre; })) p.nombre += ' (mío)';
          vis.presetsUsuario = vis.presetsUsuario.filter(function (x) { return x.nombre !== p.nombre; }).concat([p]);
        }
        guardarPropios();
        llenarLista();
        app.avisar(r.presets.length + ' ajustes importados' + (r.rechazados ? ', ' + r.rechazados + ' descartados por inválidos' : '') + '.');
      } catch (err) {
        app.avisar('No se pudo importar: ' + err.message);
      }
    });
  }

  raiz.PanelVisualAcciones = { montar: montar };
})(window);
