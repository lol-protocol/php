'use strict';

// El texto de la ficha (js/visor/formato-ficha.js) y los ajustes guardados (js/visor/ajustes-guardados.js).

const test = require('node:test');
const assert = require('node:assert/strict');

const F = require('../../js/visor/formato-ficha.js');
const AG = require('../../js/visor/ajustes-guardados.js');
const G = require('../../herramientas/generar.js');
const { DATOS } = require('./ayudas-datos.js');
const ASTROS = DATOS.astros.map(G.ajustarDerivados);

test('cada astro del catálogo tiene filas de ficha con etiqueta y valor de texto', () => {
  for (const a of ASTROS) {
    const filas = F.filasFicha(a, ASTROS);
    assert.ok(filas.length >= 8, a.id);
    for (const [etiqueta, valor] of filas) {
      assert.equal(typeof etiqueta, 'string', a.id);
      assert.equal(typeof valor, 'string', a.id + ': ' + etiqueta);
      assert.ok(!/undefined|NaN|null/.test(valor), a.id + ': ' + etiqueta + ' = ' + valor);
    }
  }
});

test('la rotación retrógrada lleva el signo y además se dice con palabras', () => {
  const rotacionDe = id => F.filasFicha(ASTROS.find(a => a.id === id), ASTROS).find(f => f[0] === 'Rotación')[1];
  assert.equal(rotacionDe('venus'), '−243,02 d (retrógrado)');
  assert.equal(rotacionDe('tierra'), '23,9 h');
});

test('las lunas muestran el nombre de su cuerpo padre, y los planetas, sus anillos', () => {
  const luna = ASTROS.find(a => a.id === 'luna');
  assert.deepEqual(F.filasFicha(luna, ASTROS).find(f => f[0] === 'Cuerpo padre'), ['Cuerpo padre', 'Tierra']);
  const saturno = ASTROS.find(a => a.id === 'saturno');
  assert.deepEqual(F.filasFicha(saturno, ASTROS).find(f => f[0] === 'Anillos'), ['Anillos', 'Sí']);
});

function almacenFalso() {
  const datos = new Map();
  return { getItem: k => (datos.has(k) ? datos.get(k) : null), setItem: (k, v) => datos.set(k, v) };
}

test('los ajustes se guardan y se leen de vuelta', () => {
  const almacen = almacenFalso();
  const g = AG.crearAjustesGuardados(() => almacen);
  assert.equal(g.leer(), null);
  g.guardar({ girando: true, velocidad: 0.3, idioma: 'ja', otro: 1 });
  assert.deepEqual(g.leer(), { girando: true, velocidad: 0.3, idioma: 'ja' });
});

test('sin almacenamiento (lanza al pedirlo) o con JSON roto, no falla', () => {
  const sin = AG.crearAjustesGuardados(() => { throw new Error('bloqueado'); });
  assert.equal(sin.leer(), null);
  assert.doesNotThrow(() => sin.guardar({ girando: false, velocidad: 0.1 }));
  const roto = almacenFalso();
  roto.setItem(AG.CLAVE_AJUSTES, '{no es json');
  assert.equal(AG.crearAjustesGuardados(() => roto).leer(), null);
});
