'use strict';

// El texto de la ficha (js/visor/formato-ficha.js) y los ajustes guardados (js/visor/ajustes-guardados.js).

const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const F = require('../../js/visor/formato-ficha.js');
const AG = require('../../js/visor/ajustes-guardados.js');
const G = require('../../herramientas/generar.js');

const DATOS = JSON.parse(fs.readFileSync(path.join(__dirname, '..', '..', 'datos', 'estatico', 'astros.json'), 'utf8'));
const ASTROS = DATOS.astros.map(G.ajustarDerivados);

test('numeroEs usa coma decimal y punto de miles', () => {
  assert.equal(F.numeroEs(1234567.891, 2), '1.234.567,89');
  assert.equal(F.numeroEs(12, 0), '12');
});

test('cientifico y horas dan el mismo texto que las tablas de generar.js', () => {
  assert.equal(F.cientifico(5.97e24), G.cientifico(5.97e24));
  assert.equal(F.horas(24), G.horas(24));
  assert.equal(F.horas(-243), G.horas(-243) + ' (retrógrado)');
});

test('cientifico no escribe nunca «10,00 ×»: al redondear hacia arriba pasa a la potencia siguiente', () => {
  for (const f of [F.cientifico, G.cientifico]) {
    assert.equal(f(9.996e22), '1,00 × 10²³');
    assert.equal(f(9.994e22), '9,99 × 10²²');
    assert.equal(f(9.996e-6), '1,00 × 10⁻⁵');
    assert.equal(f(1e21), '1,00 × 10²¹');
  }
});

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
  g.guardar({ girando: true, velocidad: 0.3, otro: 1 });
  assert.deepEqual(g.leer(), { girando: true, velocidad: 0.3 });
});

test('sin almacenamiento (lanza al pedirlo) o con JSON roto, no falla', () => {
  const sin = AG.crearAjustesGuardados(() => { throw new Error('bloqueado'); });
  assert.equal(sin.leer(), null);
  assert.doesNotThrow(() => sin.guardar({ girando: false, velocidad: 0.1 }));
  const roto = almacenFalso();
  roto.setItem(AG.CLAVE_AJUSTES, '{no es json');
  assert.equal(AG.crearAjustesGuardados(() => roto).leer(), null);
});
