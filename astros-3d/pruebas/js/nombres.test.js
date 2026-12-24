'use strict';

// Los nombres en 30 idiomas: datos/estatico/nombres.json, su limpieza (herramientas/nombres/limpiar.js) y js/nucleo/nombres.js.

const test = require('node:test');
const assert = require('node:assert/strict');

const N = require('../../js/nucleo/nombres.js');
const { limpiar, CORRECCIONES } = require('../../herramientas/nombres/limpiar.js');
const NOMBRES = require('../../datos/estatico/nombres.json');
const { ASTROS } = require('./ayudas-datos.js');

const IDS = ASTROS.map(a => a.id);
const IDIOMAS = Object.keys(NOMBRES.idiomas);

test('hay 30 idiomas, y cada astro tiene su identificador de Wikidata y su nombre en inglés', () => {
  assert.equal(IDIOMAS.length, 30);
  assert.deepEqual(Object.keys(NOMBRES.nombres).sort(), [...IDS].sort());
  assert.deepEqual(Object.keys(NOMBRES.wikidata).sort(), [...IDS].sort());
  assert.equal(new Set(Object.values(NOMBRES.wikidata)).size, IDS.length, 'identificadores repetidos');
  for (const id of IDS) {
    assert.match(NOMBRES.wikidata[id], /^Q\d+$/, id);
    assert.ok(NOMBRES.nombres[id].en, id);
  }
});

test('ningún nombre lleva restos de la etiqueta, y en un idioma no se repite entre astros', () => {
  for (const idioma of IDIOMAS.filter(i => i !== 'es')) {
    const vistos = new Map();
    for (const id of IDS) {
      const nombre = NOMBRES.nombres[id][idioma];
      if (!nombre) continue;
      assert.equal(limpiar(id, idioma, nombre, NOMBRES.nombres[id].en), nombre, `${id} (${idioma}) no está limpio`);
      assert.equal(vistos.get(nombre), undefined, `${idioma}: ${id} y ${vistos.get(nombre)} se llaman ${nombre}`);
      vistos.set(nombre, id);
    }
  }
  for (const [idioma, nombres] of Object.entries(CORRECCIONES)) {
    for (const [id, nombre] of Object.entries(nombres)) assert.equal(NOMBRES.nombres[id][idioma], nombre);
  }
});

test('limpiar: paréntesis, sufijos, chino simplificado, designación de Bayer y mayúscula sin perder la tilde griega', () => {
  assert.equal(limpiar('ceres', 'sw', 'Seresi (sayari kibete)', 'Ceres'), 'Seresi');
  assert.equal(limpiar('marte', 'hi', 'मंगल ग्रह', 'Mars'), 'मंगल');
  assert.equal(limpiar('io', 'zh', '木衛一', 'Io'), '木卫一');
  assert.equal(limpiar('hamal', 'pl', 'alfa Arietis', 'Hamal'), 'Hamal');
  assert.equal(limpiar('luna', 'sv', 'månen', 'Moon'), 'Månen');
  assert.equal(limpiar('marte', 'el', 'Άρης', 'Mars'), 'Άρης');
  assert.equal(limpiar('mimas', 'sw', undefined, 'Mimas'), 'Mimas', 'alfabeto latino: el internacional');
  assert.equal(limpiar('mimas', 'bn', undefined, 'Mimas'), null);
});

test('nombreEn: el español es el de astros.json, y lo que falta sale en inglés y así marcado', () => {
  const astro = id => ASTROS.find(a => a.id === id);
  assert.deepEqual(N.nombreEn(astro('sirio'), 'es', NOMBRES), { texto: 'Sirio A', lang: 'es' });
  assert.deepEqual(N.nombreEn(astro('marte'), 'ja', NOMBRES), { texto: '火星', lang: 'ja' });
  assert.deepEqual(N.nombreEn(astro('mimas'), 'bn', NOMBRES), { texto: 'Mimas', lang: 'en' });
});

test('idiomaValido: uno que no existe (o nada guardado) da el español', () => {
  assert.equal(N.idiomaValido('ar', NOMBRES), 'ar');
  for (const i of [undefined, null, '', 'xx', 'toString', 3]) assert.equal(N.idiomaValido(i, NOMBRES), 'es', String(i));
});
