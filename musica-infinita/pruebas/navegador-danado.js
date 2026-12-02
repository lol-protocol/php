'use strict';

// Lo dañado, en Chromium (Playwright): lo guardado en el navegador (localStorage e IndexedDB)
// corrupto o editado a mano, y archivos rotos que la persona carga (MIDI, SoundFont, sesión,
// ajustes de la MilkDrop). La aplicación tiene que arrancar, seguir sonando, decir con una frase
// clara qué no pudo leer y no dejar ningún error en la consola.
//
//   node pruebas/navegador-danado.js
//
// Necesita el paquete playwright y Chromium (variable CHROMIUM si hace falta).

const path = require('node:path');
const assert = require('node:assert/strict');
const E = require('../js/ejemplos.js');
const minima = require('./ayudas/sf2-minimo.js');
const R = require('./ayudas/mutaciones.js');

let playwright;
try {
  playwright = require('playwright');
} catch (e) {
  console.error('Falta el paquete playwright: npm i --no-save playwright');
  process.exit(2);
}

const URL = 'file://' + path.resolve(__dirname, '..', 'index.html');

async function principal() {
  const opciones = { args: ['--autoplay-policy=no-user-gesture-required'] };
  if (process.env.CHROMIUM) opciones.executablePath = process.env.CHROMIUM;
  const navegador = await playwright.chromium.launch(opciones);
  const contexto = await navegador.newContext({ viewport: { width: 1100, height: 700 } });
  const pagina = await contexto.newPage();
  const errores = [];
  pagina.on('pageerror', function (e) { errores.push(e.message); });
  pagina.on('console', function (m) {
    if (m.type() === 'error') errores.push(m.text());
  });
  const paso = function (t) { console.log('· ' + t); };
  const aviso = function () { return pagina.evaluate(function () { const a = document.getElementById('aviso'); return a.hidden ? '' : a.textContent; }); };
  const suena = async function (etiqueta) {
    const t0 = await pagina.evaluate(function () { return window.MusicaInfinita.estado.ctx.currentTime; });
    await pagina.waitForTimeout(1500);
    const e = await pagina.evaluate(function () { const s = window.MusicaInfinita.estado; return { t: s.ctx.currentTime, estado: s.ctx.state, voces: s.motor.voces.length }; });
    assert.equal(e.estado, 'running', etiqueta + ': el audio se paró');
    assert.ok(e.t > t0 + 1, etiqueta + ': el audio no avanza');
    return e;
  };

  // ---- 1. Lo guardado en el navegador está dañado
  await pagina.goto(URL);
  await pagina.waitForTimeout(500);
  // IndexedDB: registros que no son lo que la aplicación guardó
  await pagina.evaluate(async function () {
    const BD = window.Almacen.BD;
    await BD.guardarMidi({ id: 'propio:roto:3', nombre: 'roto', bytes: new ArrayBuffer(3) });
    await BD.guardarMidi({ id: 'propio:sinbytes', nombre: 'sin bytes' });
    await BD.guardarMidi({ id: 'propio:nombre-raro', nombre: 42, bytes: new ArrayBuffer(10) });
    await BD.guardarMidi({ id: 'propio:vacio', nombre: 'vacío', bytes: new ArrayBuffer(0) });
    await BD.escribir('soundfont', { nombre: 'mala.sf2', bytes: new Uint8Array([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14]).buffer });
  });
  const claves = {
    'musica-infinita:ajustes': '{"volumen": "mucho", "tempo": 99, "estilo": "inexistente", "modoVisual": "otro", "bits": 24, "semilla": 12345, "fidelidad": null, "__proto__": {"x": 1}, "reverb": -5}',
    'musica-infinita:presets': '{"no": "una lista"}',
    'musica-infinita:pistas': '[1, 2, 3]',
    'musica-infinita:sesiones': '"texto"',
    'musica-infinita:apagados': '{"tampoco": "una lista"}',
  };
  await pagina.addInitScript(function (c) {
    for (const k of Object.keys(c)) localStorage.setItem(k, c[k]);
  }, claves);
  await pagina.reload();
  await pagina.click('#empezar');
  await pagina.waitForTimeout(3500);
  const e1 = await suena('con lo guardado dañado');
  assert.ok(e1.voces > 0, 'no suena nada con lo guardado dañado');
  const ajustes = await pagina.evaluate(function () { const s = window.MusicaInfinita.estado; return Object.assign({}, s.ajustes); });
  assert.equal(ajustes.volumen, 0.8, 'un volumen que no es número debe volver al de siempre');
  assert.equal(ajustes.tempo, 1.4, 'un tempo fuera de rango debe quedar en el tope');
  assert.equal(ajustes.reverb, 0);
  assert.equal(ajustes.estilo, 'auto');
  assert.equal(ajustes.modoVisual, 'milkdrop');
  assert.equal(ajustes.bits, '16');
  assert.equal(ajustes.semilla, '');
  assert.equal(ajustes.fidelidad, 0.6);
  const lista = await pagina.evaluate(function () { return window.MusicaInfinita.estado.canciones.map(function (c) { return { nombre: c.nombre, origen: c.origen, ok: !!c.analisis, error: c.error || null }; }); });
  assert.equal(lista.filter(function (c) { return c.origen === 'ejemplo'; }).length, 7, 'los ejemplos tienen que seguir');
  assert.ok(lista.some(function (c) { return c.nombre === 'sin bytes'; }) === false, 'un registro sin bytes no es un MIDI');
  assert.ok(lista.some(function (c) { return c.nombre === 'Sin nombre' && c.origen === 'propio'; }), 'un MIDI guardado con nombre que no es texto se llama «Sin nombre»');
  assert.ok(!(await pagina.evaluate(function () { return document.getElementById('estado-sf').textContent.indexOf('mala.sf2') >= 0 && !!window.MusicaInfinita.estado.sf; })), 'una SoundFont dañada no puede quedar activa');
  paso('arranca y suena con ajustes, listas, sesiones, MIDI y SoundFont guardados dañados (' + lista.length + ' canciones en la lista)');

  // abrir el panel de sesiones y el de la MilkDrop con lo dañado no rompe nada
  await pagina.mouse.move(350, 300);
  await pagina.waitForTimeout(500);
  assert.equal(await pagina.evaluate(function () { return Array.isArray(window.MusicaInfinita.estado.panelSesiones.datos.favoritos); }), true);
  paso('el panel de sesiones se queda con una sesión vacía en vez de la dañada');

  // ---- 2. Archivos rotos que se cargan a mano
  const ejemplo = E.aMidi(E.EJEMPLOS[0]);
  const rotos = [
    ['no-es-midi.mid', Buffer.from('esto no es un MIDI, es texto')],
    ['cortado.mid', Buffer.from(ejemplo.slice(0, Math.floor(ejemplo.length / 2)))],
    ['vacio.mid', Buffer.alloc(0)],
    ['aleatorio.mid', Buffer.from(R.mutar(ejemplo, R.azar(99), 8))],
  ];
  for (const [nombre, buffer] of rotos) {
    const antes = await pagina.evaluate(function () { return window.MusicaInfinita.estado.canciones.length; });
    await pagina.setInputFiles('#archivo-midi', { name: nombre, mimeType: 'audio/midi', buffer: buffer });
    await pagina.waitForTimeout(400);
    const a = await aviso();
    const despues = await pagina.evaluate(function () { return window.MusicaInfinita.estado.canciones.length; });
    // un archivo muerto no se lista; si el cortado todavía se lee, se carga y no hay error
    if (despues === antes) assert.match(a, /No se pudo leer «/, nombre + ': el aviso no dice cuál archivo ni por qué: «' + a + '»');
    await suena(nombre);
  }
  paso('MIDI rotos (texto, cortado, vacío, bytes al azar): avisa cuál no pudo leer y la música sigue');

  const sf = minima.crear();
  const sfRotas = [
    ['texto.sf2', Buffer.from('esto no es una SoundFont de ninguna manera')],
    ['cortada.sf2', Buffer.from(sf.slice(0, Math.floor(sf.length / 2)))],
    ['aleatoria.sf3', Buffer.from(R.mutar(sf, R.azar(7), 9))],
  ];
  for (const [nombre, buffer] of sfRotas) {
    await pagina.setInputFiles('#archivo-sf2', { name: nombre, mimeType: 'application/octet-stream', buffer: buffer });
    await pagina.waitForTimeout(500);
    const a = await aviso();
    const activa = await pagina.evaluate(function () { return !!window.MusicaInfinita.estado.sf; });
    if (!activa) assert.match(a, /SoundFont/, nombre + ': sin aviso claro: «' + a + '»');
    await suena(nombre);
    if (activa) await pagina.click('#quitar-sf2');
  }
  paso('SoundFont rotas (texto, cortada, bytes al azar): avisa y los instrumentos propios siguen sonando');

  const sesionesMalas = ['', 'no es json', '[]', 'null', '{"hola": 1}', '{"favoritos": "no"}', '{"version": 1, "favoritos": [null, 3, {"semilla": {}}]}', '{'.repeat(3000)];
  for (const t of sesionesMalas) {
    await pagina.setInputFiles('#ses-importar', { name: 'sesion.json', mimeType: 'application/json', buffer: Buffer.from(t) });
    await pagina.waitForTimeout(250);
  }
  assert.equal(await pagina.evaluate(function () { return Array.isArray(window.MusicaInfinita.estado.panelSesiones.datos.favoritos); }), true);
  await suena('sesiones rotas');
  paso('sesiones importadas rotas (8 variantes): la música sigue y las listas siguen siendo listas');

  const presetsMalos = ['', 'no es json', '[]', 'null', '{"hola": 1}', '{"nombre": 5, "ajustes": "x"}', '[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[[['];
  for (const t of presetsMalos) {
    await pagina.setInputFiles('#preset-importar', { name: 'ajustes.json', mimeType: 'application/json', buffer: Buffer.from(t) });
    await pagina.waitForTimeout(250);
  }
  await suena('ajustes de la MilkDrop rotos');
  paso('ajustes de la MilkDrop importados rotos (7 variantes): la música sigue');

  await navegador.close();
  assert.deepEqual(errores, [], 'errores en la página');
  console.log('Todo bien.');
}

principal().catch(function (e) {
  console.error(e);
  process.exit(1);
});
