'use strict';

// El astro que pide la dirección y el enlace de la ficha a efemerides/ (js/visor/enlaces.js).

const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const EN = require('../../js/visor/enlaces.js');
const { ASTROS } = require('./ayudas-datos.js');

test('la dirección abre un astro por su id; sin id o con uno que no existe, ninguno', () => {
  assert.equal(EN.astroDelFragmento('#marte', ASTROS), 'marte');
  for (const f of ['', '#', '#vulcano', '#Marte', '#%E0%A4%A', undefined]) assert.equal(EN.astroDelFragmento(f, ASTROS), null, String(f));
});

test('enlazan a efemerides/ justo los astros que efemerides/ calcula, y la página existe', () => {
  const calculados = require('../../../efemerides/js/efemerides.js').CUERPOS;
  assert.deepEqual([...EN.CON_EFEMERIDES].sort(), [...calculados].sort());
  const conEnlace = ASTROS.filter(a => EN.enlaceAEfemerides(a));
  assert.deepEqual(conEnlace.map(a => a.id).sort(), [...calculados].sort());
  for (const a of conEnlace) {
    assert.ok(fs.existsSync(path.join(__dirname, '..', '..', EN.enlaceAEfemerides(a).href)), a.id);
  }
});
