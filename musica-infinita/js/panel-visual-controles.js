/*
 * Panel de ajustes de la MilkDrop: los controles (deslizadores, forma de la onda, espejo y
 * lista de ajustes) y cómo se muestran los valores del ajuste en uso.
 *
 * Solo navegador. Parte del panel (ver panel-visual.js): se carga antes de él.
 */
(function (raiz) {
  'use strict';

  const VP = raiz.VisualPuro;

  function montar(espacio) {
    const { $, vis, sel, controles } = espacio;

    const sliders = {};
    for (const k of VP.CLAVES_NUMERICAS) {
      const lim = VP.LIMITES[k];
      const lab = document.createElement('label');
      lab.textContent = lim.etiqueta + ' ';
      const v = document.createElement('span');
      const inp = document.createElement('input');
      inp.type = 'range';
      inp.min = lim.min;
      inp.max = lim.max;
      inp.step = lim.paso;
      inp.id = 'preset-' + k;
      inp.addEventListener('input', function () {
        vis.editarPreset(k, inp.value);
        v.textContent = Number(inp.value).toFixed(3);
      });
      lab.append(v, inp);
      controles.append(lab);
      sliders[k] = { inp: inp, v: v };
    }
    const labOnda = document.createElement('label');
    labOnda.textContent = 'Forma de la onda ';
    const selOnda = document.createElement('select');
    selOnda.id = 'preset-onda';
    VP.FORMAS_ONDA.forEach(function (n, i) {
      const o = document.createElement('option');
      o.value = i;
      o.textContent = n;
      selOnda.append(o);
    });
    selOnda.addEventListener('change', function () { vis.editarPreset('onda', selOnda.value); });
    labOnda.append(selOnda);
    const labCal = document.createElement('label');
    const chkCal = document.createElement('input');
    chkCal.type = 'checkbox';
    chkCal.id = 'preset-caleido';
    chkCal.addEventListener('change', function () { vis.editarPreset('caleido', chkCal.checked ? 1 : 0); });
    labCal.append(chkCal, ' espejo (caleidoscopio)');
    controles.append(labOnda, labCal);

    function mostrarValores() {
      const p = vis.presetEnUso();
      for (const k of VP.CLAVES_NUMERICAS) {
        sliders[k].inp.value = p[k];
        sliders[k].v.textContent = Number(p[k]).toFixed(3);
      }
      selOnda.value = String(p.onda);
      chkCal.checked = p.caleido > 0.5;
      sel.value = p.nombre;
    }

    function llenarLista() {
      sel.textContent = '';
      const grupo = function (titulo, lista) {
        if (!lista.length) return;
        const g = document.createElement('optgroup');
        g.label = titulo;
        for (const p of lista) {
          const o = document.createElement('option');
          o.value = p.nombre;
          o.textContent = p.nombre;
          g.append(o);
        }
        sel.append(g);
      };
      grupo('De fábrica', VP.PRESETS);
      grupo('Míos', vis.presetsUsuario);
      mostrarValores();
    }

    sel.addEventListener('change', function () {
      const p = vis.listaPresets().find(function (x) { return x.nombre === sel.value; });
      if (p) {
        vis.ponerPreset(p, vis.fijo);
        mostrarValores();
      }
    });
    $('preset-fijo').addEventListener('change', function (e) { vis.fijo = e.target.checked; });

    Object.assign(espacio, { mostrarValores: mostrarValores, llenarLista: llenarLista });
  }

  raiz.PanelVisualControles = { montar: montar };
})(window);
