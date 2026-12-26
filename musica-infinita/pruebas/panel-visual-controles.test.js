'use strict';

// PanelVisualControles.montar (panel-visual-controles.js) construye los controles del panel de la
// MilkDrop: un deslizador por parámetro, la forma de la onda, el espejo, la lista de ajustes, y
// muestra los valores del ajuste en uso. Solo corre en el navegador, así que se carga en un
// contexto aislado con el DOM falso (pruebas/ayudas/dom-falso.js) y el VisualPuro de verdad; se
// anota todo lo que se crea y se escribe, se disparan todos los escuchas, se llena la lista y se
// muestran varios ajustes, y un hash resume el registro. Si se reordena el código y el hash no
// cambia, el panel hace lo mismo. Si cambias a propósito cómo es el panel, el hash cambia: actualízalo.

const test = require('node:test');
const assert = require('node:assert/strict');
const crypto = require('node:crypto');
const { cargar } = require('./ayudas/modulos.js');
const DomFalso = require('./ayudas/dom-falso.js');
const VP = require('../js/visual-puro.js');

function trazar() {
  const dom = DomFalso.crear();
  const r = dom.registro;
  const ventana = { VisualPuro: VP, document: dom.documento };
  cargar(ventana, ['dom', 'panel-visual-controles']);

  const presetsUsuario = [{ nombre: 'Mío' }];
  const completo = (p) => Object.assign({ nombre: 'x', onda: 0, caleido: 0 }, Object.fromEntries(VP.CLAVES_NUMERICAS.map((k) => [k, VP.LIMITES[k].min])), p);
  const enUso = [completo({ nombre: 'Uno', onda: 1 }), completo({ nombre: 'Mío', onda: 2, caleido: 0.9, zoom: 1.075 }), completo({ nombre: 'Tres', onda: 3, caleido: 0.5 })];
  let usado = 0;
  let fijo = false;
  const vis = {
    presetsUsuario: presetsUsuario,
    presetEnUso: function () { return enUso[usado]; },
    listaPresets: function () { return VP.PRESETS.concat(presetsUsuario); },
    editarPreset: function (k, v) { r.push('vis.editarPreset ' + k + ' ' + JSON.stringify(v)); },
    ponerPreset: function (p, f) { r.push('vis.ponerPreset ' + p.nombre + ' fijo=' + f); },
  };
  Object.defineProperty(vis, 'fijo', { get: function () { return fijo; }, set: function (v) { fijo = v; r.push('vis.fijo=' + v); } });
  const sel = dom.elemento('lista', 'select');
  const controles = dom.elemento('controles');
  const espacio = { $: dom.documento.getElementById, vis: vis, sel: sel, controles: controles };

  ventana.PanelVisualControles.montar(espacio);
  r.push('espacio: ' + Object.keys(espacio).sort().join(','));

  const disparar = (nombre, evento, ev, etiqueta) => {
    const l = dom.registrados(nombre, evento);
    assert.equal(l.length, 1, nombre + ' ' + evento);
    r.push('>>> ' + etiqueta);
    l[0].fn(ev);
  };
  const creado = (re) => dom.creados.filter((e) => re.test(e.nombre));

  // cada deslizador, en el mínimo y en el máximo
  const deslizadores = dom.creados.filter((e) => e.type === 'range');
  assert.equal(deslizadores.length, VP.CLAVES_NUMERICAS.length);
  for (const inp of deslizadores) {
    for (const extremo of ['min', 'max']) {
      inp.value = inp[extremo];
      disparar(inp.nombre, 'input', {}, inp.id + ' ' + extremo);
    }
  }
  // forma de la onda y espejo
  const onda = dom.creados.find((e) => e.id === 'preset-onda');
  for (const v of ['0', String(VP.FORMAS_ONDA.length - 1)]) { onda.value = v; disparar(onda.nombre, 'change', {}, 'onda ' + v); }
  const espejo = dom.creados.find((e) => e.id === 'preset-caleido');
  for (const v of [true, false]) { espejo.checked = v; disparar(espejo.nombre, 'change', {}, 'espejo ' + v); }
  // la lista de ajustes: uno de fábrica, uno propio y uno que no existe
  for (const nombre of [VP.PRESETS[0].nombre, 'Mío', 'no existe']) {
    sel.value = nombre;
    fijo = nombre === 'Mío'; // el ajuste propio se elige con «fijo» activo; los demás, sin él
    disparar('lista', 'change', {}, 'lista ' + nombre + ' fijo=' + fijo);
  }
  fijo = true;
  for (const v of [true, false]) disparar('preset-fijo', 'change', { target: { checked: v } }, 'fijo ' + v);
  // llenar la lista con y sin ajustes propios, y mostrar cada ajuste en uso
  r.push('=== llenarLista con ajustes propios');
  espacio.llenarLista();
  presetsUsuario.length = 0;
  r.push('=== llenarLista sin ajustes propios');
  espacio.llenarLista();
  for (usado = 0; usado < enUso.length; usado++) {
    r.push('=== mostrarValores ' + enUso[usado].nombre);
    espacio.mostrarValores();
  }
  return { registro: r, creados: creado(/./).length, deslizadores: deslizadores.length };
}

const resumen = (registro) => crypto.createHash('sha256').update(registro.join('\n')).digest('hex').slice(0, 16);

test('el panel de controles de la MilkDrop no cambia (hash de referencia)', () => {
  const a = trazar();
  assert.equal(resumen(trazar().registro), resumen(a.registro), 'dos pasadas iguales dan el mismo registro');
  assert.ok(a.registro.length > 150, 'el registro es muy corto: ' + a.registro.length);
  assert.equal(resumen(a.registro), 'ccd60f1f24f48f5e');
});

test('monta un deslizador por parámetro, la onda con todas sus formas y el espejo, y devuelve sus funciones', () => {
  const t = trazar();
  const r = t.registro.join('\n');
  assert.equal(t.deslizadores, VP.CLAVES_NUMERICAS.length);
  for (const k of VP.CLAVES_NUMERICAS) assert.match(r, new RegExp('input#\\d+\\.id="preset-' + k + '"'), k);
  assert.match(r, /^espacio: \$,controles,llenarLista,mostrarValores,sel,vis$/m);
  VP.FORMAS_ONDA.forEach((nombre, i) => assert.match(r, new RegExp('select#\\d+\\.append\\(option#\\d+ value=' + i + ' text=' + JSON.stringify(nombre) + '\\)'), nombre));
  assert.match(r, /input#\d+\.id="preset-caleido"/);
  // elegir un ajuste de la lista lo pone (con el «fijo» que tenga el visualizador) y uno que no existe no hace nada
  assert.match(r, />>> lista Mío fijo=true\nvis\.ponerPreset Mío fijo=true/);
  assert.match(r, />>> lista no existe fijo=false\n>>> fijo true\nvis\.fijo=true/);
  // los ajustes propios van en su grupo, y sin ninguno no hay grupo
  assert.match(r, /optgroup#\d+\.label="Míos"/);
  const despues = r.slice(r.indexOf('=== llenarLista sin ajustes propios'), r.indexOf('=== mostrarValores'));
  assert.doesNotMatch(despues, /Míos/);
  assert.match(despues, /optgroup#\d+\.label="De fábrica"/);
});
