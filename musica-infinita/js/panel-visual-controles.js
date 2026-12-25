/*
 * Panel de ajustes de la MilkDrop: los controles (deslizadores, forma de la onda, espejo y
 * lista de ajustes) y cómo se muestran los valores del ajuste en uso.
 *
 * Solo navegador. Parte del panel (ver panel-visual.js): se carga antes de él.
 */
(function (raiz) {
  'use strict';

  const VP = raiz.VisualPuro;

  /** Un deslizador por parámetro numérico del ajuste: devuelve { clave: { inp, v } } y los añade a `controles`. */
  function crearDeslizadores(vis, controles) {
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
    return sliders;
  }

  /** El selector de la forma de la onda: devuelve { etiqueta, selector }. */
  function crearOnda(vis) {
    const etiqueta = document.createElement('label');
    etiqueta.textContent = 'Forma de la onda ';
    const selector = document.createElement('select');
    selector.id = 'preset-onda';
    VP.FORMAS_ONDA.forEach(function (n, i) {
      const o = document.createElement('option');
      o.value = i;
      o.textContent = n;
      selector.append(o);
    });
    selector.addEventListener('change', function () { vis.editarPreset('onda', selector.value); });
    etiqueta.append(selector);
    return { etiqueta: etiqueta, selector: selector };
  }

  /** La casilla del espejo (caleidoscopio): devuelve { etiqueta, casilla }. */
  function crearEspejo(vis) {
    const etiqueta = document.createElement('label');
    const casilla = document.createElement('input');
    casilla.type = 'checkbox';
    casilla.id = 'preset-caleido';
    casilla.addEventListener('change', function () { vis.editarPreset('caleido', casilla.checked ? 1 : 0); });
    etiqueta.append(casilla, ' espejo (caleidoscopio)');
    return { etiqueta: etiqueta, casilla: casilla };
  }

  /** Pone en los controles los valores del ajuste que está en uso y su nombre en la lista. */
  function mostrarValores(vis, sel, sliders, selOnda, chkCal) {
    const p = vis.presetEnUso();
    for (const k of VP.CLAVES_NUMERICAS) {
      sliders[k].inp.value = p[k];
      sliders[k].v.textContent = Number(p[k]).toFixed(3);
    }
    selOnda.value = String(p.onda);
    chkCal.checked = p.caleido > 0.5;
    sel.value = p.nombre;
  }

  /** Una lista de opciones con título (un optgroup), si hay algo que listar. */
  function grupoDeAjustes(sel, titulo, lista) {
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
  }

  function montar(espacio) {
    const { $, vis, sel, controles } = espacio;

    const sliders = crearDeslizadores(vis, controles);
    const onda = crearOnda(vis);
    const espejo = crearEspejo(vis);
    controles.append(onda.etiqueta, espejo.etiqueta);

    const mostrar = function () { mostrarValores(vis, sel, sliders, onda.selector, espejo.casilla); };

    function llenarLista() {
      sel.textContent = '';
      grupoDeAjustes(sel, 'De fábrica', VP.PRESETS);
      grupoDeAjustes(sel, 'Míos', vis.presetsUsuario);
      mostrar();
    }

    sel.addEventListener('change', function () {
      const p = vis.listaPresets().find(function (x) { return x.nombre === sel.value; });
      if (p) {
        vis.ponerPreset(p, vis.fijo);
        mostrar();
      }
    });
    $('preset-fijo').addEventListener('change', function (e) { vis.fijo = e.target.checked; });

    Object.assign(espacio, { mostrarValores: mostrar, llenarLista: llenarLista });
  }

  raiz.PanelVisualControles = { montar: montar };
})(window);
