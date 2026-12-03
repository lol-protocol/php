'use strict';

// Robustez ante archivos dañados o hostiles: el MIDI, la SoundFont, la sesión exportada y los ajustes de
// la MilkDrop vienen de fuera, y la aplicación los lee sin pedir permiso. Para cada lector y cada
// variante dañada se exige:
//
//   1. que termine pronto (ni se cuelgue ni haga cuentas enormes),
//   2. que dé un resultado válido o lance un `Error` con un mensaje claro: nunca un TypeError, un
//      RangeError ni un ReferenceError, que quieren decir que el lector se tropezó con sus propios
//      supuestos (un RangeError de «array demasiado largo» es lo que pasa cuando el archivo dice que
//      mide 4 GB y el código le cree),
//   3. y que lo que se lee bien, siga siendo utilizable (se analiza y se compone sin romperse).
//
// Todo es determinista (semillas fijas): un fallo se repite con el mismo número.

const test = require('node:test');
const assert = require('node:assert/strict');
const M = require('../js/midi.js');
const SF = require('../js/sf2.js');
const A = require('../js/analisis.js');
const E = require('../js/ejemplos.js');
const G = require('../js/generador.js');
const S = require('../js/sesiones.js');
const VP = require('../js/visual-puro.js');
const R = require('./ayudas/mutaciones.js');
const minima = require('./ayudas/sf2-minimo.js');

const ESTRATEGIAS = 10;

/** Corre f(entrada) y exige: pronto, y bien o con un Error de los nuestros. Devuelve {ok, valor, error}. */
function seguro(f, entrada, etiqueta, maxMs) {
  const t0 = performance.now();
  let valor;
  let error = null;
  try {
    valor = f(entrada);
  } catch (e) {
    error = e;
  }
  const ms = performance.now() - t0;
  assert.ok(ms < (maxMs || 1500), etiqueta + ': tardó ' + ms.toFixed(0) + ' ms');
  if (error) {
    assert.ok(error instanceof Error, etiqueta + ': lanzó algo que no es un Error: ' + String(error));
    assert.ok(
      error.constructor === Error,
      etiqueta + ': lanzó un ' + error.constructor.name + ' («' + error.message + '»): el lector se tropezó con un archivo dañado en vez de decir que está dañado'
    );
    assert.ok(typeof error.message === 'string' && error.message.length > 5, etiqueta + ': el mensaje de error no dice nada');
  }
  return { ok: !error, valor: valor, error: error };
}

// ------------------------------------------------------------ MIDI

const MIDIS_BASE = E.EJEMPLOS.slice(0, 4).map(function (ej) { return E.aMidi(ej); });
// uno con varias pistas, tempos, compases y cambios de programa
MIDIS_BASE.push(M.escribir({
  ppq: 96,
  tempos: [{ pulso: 0, bpm: 90 }, { pulso: 8, bpm: 140 }],
  compas: [3, 4],
  pistas: [
    { nombre: 'Melodía', canal: 0, programa: 73, notas: [60, 62, 64, 65, 67, 69, 71, 72].map(function (n, i) { return { nota: n, inicio: i, dur: 0.9, vel: 90, programa: i > 4 ? 40 : 73 }; }) },
    { nombre: 'Bajo', canal: 2, programa: 33, notas: [36, 43, 36, 41].map(function (n, i) { return { nota: n, inicio: i * 2, dur: 1.8, vel: 70 }; }) },
    { nombre: 'Batería', canal: 9, notas: [36, 38, 36, 38, 42, 42].map(function (n, i) { return { nota: n, inicio: i, dur: 0.2, vel: 100 }; }) },
  ],
}));

test('MIDI: miles de variantes dañadas dan un error claro o un archivo que se puede analizar y componer', function () {
  const r = R.azar(20261127);
  let leidos = 0;
  let rotos = 0;
  let analizados = 0;
  for (let i = 0; i < 6000; i++) {
    const base = MIDIS_BASE[i % MIDIS_BASE.length];
    const bytes = R.mutar(base, r, i % ESTRATEGIAS);
    const res = seguro(M.leer, bytes, 'MIDI #' + i + ' (estrategia ' + (i % ESTRATEGIAS) + ')');
    if (!res.ok) {
      rotos++;
      continue;
    }
    leidos++;
    const m = res.valor;
    // lo que se lee tiene que ser coherente
    assert.ok(Array.isArray(m.notas) && Number.isFinite(m.duracion), 'MIDI #' + i + ': resultado incoherente');
    for (const n of m.notas) {
      assert.ok(Number.isFinite(n.inicio) && Number.isFinite(n.dur) && n.dur >= 0 && n.nota >= 0 && n.nota <= 127 && n.canal >= 0 && n.canal <= 15, 'MIDI #' + i + ': una nota con valores imposibles ' + JSON.stringify(n));
      if (n.vel < 0 || n.vel > 127) assert.fail('MIDI #' + i + ': velocidad fuera de rango ' + n.vel);
    }
    // y se analiza y se compone sin romperse
    const a = seguro(function (x) { return A.analizar(x, 'x'); }, m, 'análisis del MIDI #' + i, 2500);
    assert.ok(a.ok, 'MIDI #' + i + ': el análisis lanzó ' + (a.error && a.error.message));
    A.candidatas(m);
    if (a.valor) {
      analizados++;
      const gen = seguro(function (an) { return new G.Generador({ canciones: [an], semilla: i }).eventosHasta(25); }, a.valor, 'composición con el MIDI #' + i, 4000);
      assert.ok(gen.ok, 'MIDI #' + i + ': componer lanzó ' + (gen.error && gen.error.message));
      for (const e of gen.valor) assert.ok(Number.isFinite(e.t) && Number.isFinite(e.dur) && (e.tipo === 'info' || (e.nota >= 0 && e.nota <= 127)), 'MIDI #' + i + ': un evento imposible ' + JSON.stringify(e).slice(0, 120));
    }
  }
  // la prueba tiene que haber probado de verdad las dos ramas
  assert.ok(rotos > 600, 'muy pocos archivos rotos (' + rotos + '): las mutaciones no rompen lo suficiente');
  assert.ok(leidos > 600, 'muy pocos archivos que se lean (' + leidos + '): las mutaciones rompen demasiado');
  assert.ok(analizados > 100, 'muy pocos archivos analizados (' + analizados + ')');
});

test('MIDI: casos hostiles escritos a mano', function () {
  const cab = function (formato, pistas, div) { return [0x4d, 0x54, 0x68, 0x64, 0, 0, 0, 6, 0, formato, 0, pistas, div >> 8, div & 255]; };
  const trk = function (datos) { return [0x4d, 0x54, 0x72, 0x6b, 0, 0, 0, datos.length].concat(datos); };
  const casos = {
    'vacío': [],
    'un byte': [0x4d],
    'solo la cabecera': cab(1, 1, 96),
    'cabecera de largo enorme': [0x4d, 0x54, 0x68, 0x64, 0xff, 0xff, 0xff, 0xff, 0, 1, 0, 1, 0, 96],
    'cero pistas': cab(1, 0, 96),
    '65535 pistas anunciadas': cab(1, 0, 96).slice(0, 10).concat([0xff, 0xff, 0, 96]),
    'división cero': cab(0, 1, 0).concat(trk([0, 0xff, 0x2f, 0])),
    'división SMPTE': cab(0, 1, 0xe728).concat(trk([0, 0x90, 60, 100, 0x60, 0x80, 60, 0, 0, 0xff, 0x2f, 0])),
    'pista de largo enorme': cab(0, 1, 96).concat([0x4d, 0x54, 0x72, 0x6b, 0xff, 0xff, 0xff, 0xff, 0, 0xff, 0x2f, 0]),
    'tiempo delta de más de 4 bytes': cab(0, 1, 96).concat(trk([0xff, 0xff, 0xff, 0xff, 0xff, 0x7f, 0x90, 60, 100, 0xff, 0x2f, 0])),
    'sysex enorme': cab(0, 1, 96).concat(trk([0, 0xf0, 0xff, 0xff, 0xff, 0x7f, 1, 2, 3])),
    'meta enorme': cab(0, 1, 96).concat(trk([0, 0xff, 0x03, 0xff, 0xff, 0xff, 0x7f, 65])),
    'tempo cero': cab(0, 1, 96).concat(trk([0, 0xff, 0x51, 3, 0, 0, 0, 0, 0x90, 60, 100, 96, 0x80, 60, 0, 0, 0xff, 0x2f, 0])),
    'running status sin estado': cab(0, 1, 96).concat(trk([0, 60, 100, 0, 0xff, 0x2f, 0])),
    'nota encendida millones de veces': cab(0, 1, 96).concat(trk(new Array(3000).fill([0, 0x90, 60, 100]).flat().concat([0xff, 0x2f, 0]))),
    'RIFF sin datos MIDI': [0x52, 0x49, 0x46, 0x46, 0, 0, 0, 0, 0x52, 0x4d, 0x49, 0x44],
  };
  for (const nombre of Object.keys(casos)) {
    const res = seguro(M.leer, new Uint8Array(casos[nombre]), 'MIDI hostil «' + nombre + '»');
    if (res.ok) {
      const a = seguro(function (x) { return A.analizar(x, 'x'); }, res.valor, 'análisis de «' + nombre + '»');
      assert.ok(a.ok, nombre);
    }
  }
  // un compás imposible (127 / 2^192, de un archivo dañado) se ignora: antes el análisis no terminaba nunca
  for (const [num, exp] of [[127, 192], [0, 2], [4, 255], [255, 2]]) {
    const notas = [];
    for (let i = 0; i < 10; i++) notas.push(0, 0x90, 60 + (i % 5), 100, 48, 0x80, 60 + (i % 5), 0);
    const mid = M.leer(new Uint8Array(cab(0, 1, 96).concat(trk([0, 0xff, 0x58, 4, num, exp, 24, 8].concat(notas, [0, 0xff, 0x2f, 0])))));
    const an = seguro(function (x) { return A.analizar(x, 'x'); }, mid, 'compás ' + num + '/2^' + exp, 1000);
    assert.ok(an.ok && an.valor, 'compás ' + num + '/2^' + exp + ': no se analizó');
    assert.equal(an.valor.pulsosCompas, 4);
    assert.ok(new G.Generador({ canciones: [an.valor], semilla: 1 }).eventosHasta(10).length > 0);
  }
  // lo que no es un MIDI dice que no lo es
  assert.throws(function () { M.leer(new Uint8Array(0)); }, /MIDI/);
  assert.throws(function () { M.leer(null); }, /ArrayBuffer/);
  // 100 000 notas (un MIDI grande de verdad) se leen y se analizan rápido
  const notas = [];
  for (let i = 0; i < 100000; i++) notas.push({ nota: 40 + (i % 40), inicio: i * 0.25, dur: 0.2, vel: 80 });
  const grande = M.escribir({ pistas: [{ nombre: 'Melody', canal: 0, notas: notas }] });
  const t0 = performance.now();
  const m = M.leer(grande);
  A.analizar(m, 'grande');
  assert.ok(performance.now() - t0 < 6000, 'un MIDI de 100 000 notas tardó ' + (performance.now() - t0).toFixed(0) + ' ms');
  assert.equal(m.notas.length, 100000);
});

// ------------------------------------------------------------ SoundFont

test('SoundFont: variantes dañadas dan un error claro o una SoundFont de la que se puede pedir cualquier nota', function () {
  const bases = [minima.crear(), minima.crear({ ogg: [Buffer.from('OggS fake 1'), Buffer.from('OggS fake 22')] })];
  const r = R.azar(1127);
  let rotas = 0;
  let leidas = 0;
  for (let i = 0; i < 5000; i++) {
    const bytes = R.mutar(bases[i % 2], r, i % ESTRATEGIAS);
    const res = seguro(SF.leer, bytes, 'SoundFont #' + i + ' (estrategia ' + (i % ESTRATEGIAS) + ')');
    if (!res.ok) {
      rotas++;
      continue;
    }
    leidas++;
    const sf = res.valor;
    // pedir notas a una SoundFont dañada no puede romper: da regiones válidas o ninguna
    for (const [prog, nota, vel, perc] of [[0, 60, 100, false], [1, 69, 1, false], [2, 127, 127, false], [0, 36, 64, true], [127, 0, 0, false]]) {
      const reg = seguro(function () { return SF.regiones(sf, prog, nota, vel, perc); }, null, 'regiones de la SoundFont #' + i);
      assert.ok(reg.ok, 'SoundFont #' + i + ': pedir una nota lanzó ' + (reg.error && reg.error.message));
      for (const g of reg.valor) {
        assert.ok(Number.isFinite(g.relacion) && g.relacion > 0 && Number.isFinite(g.ganancia) && g.ganancia >= 0 && g.ganancia <= 1 && Math.abs(g.pan) <= 1, 'SoundFont #' + i + ': una región con valores imposibles');
        assert.ok(g.env.liberacion > 0 && Number.isFinite(g.env.ataque) && Number.isFinite(g.env.sustain), 'SoundFont #' + i + ': envolvente imposible');
      }
    }
    SF.listaPresets(sf);
  }
  assert.ok(rotas > 500, 'pocas SoundFonts rotas (' + rotas + ')');
  assert.ok(leidas > 500, 'pocas SoundFonts que se lean (' + leidas + ')');
});

test('SoundFont: lo hostil escrito a mano (tamaños que mienten) no reserva memoria ni se cuelga', function () {
  const base = minima.crear();
  const dv = function (b) { return new DataView(b.buffer, b.byteOffset, b.byteLength); };
  const casos = {
    'vacía': new Uint8Array(0),
    'solo RIFF sfbk': Uint8Array.from([0x52, 0x49, 0x46, 0x46, 4, 0, 0, 0, 0x73, 0x66, 0x62, 0x6b]),
    'tamaño RIFF enorme': (function () { const b = Uint8Array.from(base); dv(b).setUint32(4, 0xffffffff, true); return b; })(),
  };
  // el trozo smpl dice medir 4 GB: es lo que haría que `new Int16Array(largo)` reservara memoria o fallara con un RangeError
  const buscar = function (b, id) {
    for (let i = 0; i + 4 <= b.length; i++) if (String.fromCharCode(b[i], b[i + 1], b[i + 2], b[i + 3]) === id) return i;
    return -1;
  };
  for (const id of ['smpl', 'phdr', 'pbag', 'pgen', 'inst', 'ibag', 'igen', 'shdr', 'LIST']) {
    for (const v of [0xffffffff, 0x7fffffff, 0x10000000]) {
      const b = Uint8Array.from(base);
      const i = buscar(b, id);
      assert.ok(i > 0, 'no encontré ' + id);
      dv(b).setUint32(i + 4, v, true);
      casos['trozo ' + id + ' de ' + v.toString(16)] = b;
    }
  }
  for (const nombre of Object.keys(casos)) {
    const res = seguro(SF.leer, casos[nombre], 'SoundFont hostil «' + nombre + '»', 1500);
    if (res.ok) seguro(function () { return SF.regiones(res.valor, 0, 60, 100, false); }, null, 'regiones de «' + nombre + '»');
  }
});

// ------------------------------------------------------------ sesiones y ajustes (JSON)

function sesionBase() {
  const f = S.crearFavorito({ nombre: 'Favorita', semilla: 'semilla', ajustes: { fidelidad: 0.7, estilo: 'pop' }, canciones: ['ejemplo:a', 'propio:x:10'], pistas: { 'propio:x:10': '1:0' }, generador: 1, ahora: 1000 }, [], { estilos: ['pop'] });
  const l = S.agregarItem(S.crearLista('Lista', [], 5), { tipo: 'favorito', ref: f.id, minutos: 4 });
  return S.exportarSesion({
    ajustes: { fidelidad: 0.7, volumen: 0.5, modoVisual: 'notas' },
    favoritos: [f],
    listas: [l],
    presets: [VP.PRESETS[0]],
    canciones: [{ id: 'ejemplo:a', nombre: 'A', activo: true }, { id: 'propio:x:10', nombre: 'X', activo: false, bytes: new Uint8Array([1, 2, 3, 4]) }],
    incluirMidi: true,
    estilos: ['pop'],
    modos: ['notas'],
  });
}

test('sesión importada: variantes dañadas dan un error claro o una sesión saneada', function () {
  const base = sesionBase();
  const r = R.azar(777);
  let buenas = 0;
  for (let i = 0; i < 3000; i++) {
    const texto = R.mutarTexto(base, r, i);
    const res = seguro(function (t) { return S.importarSesion(t, { estilos: ['pop'], modos: ['notas'] }); }, texto, 'sesión #' + i, 2500);
    if (!res.ok) continue;
    buenas++;
    const s = res.valor;
    for (const f of s.favoritos) {
      assert.ok(f.id && f.semilla && f.nombre.length <= S.MAX.nombre && f.semilla.length <= S.MAX.semilla, 'sesión #' + i + ': favorito sin sanear');
      for (const k of Object.keys(f.ajustes)) assert.ok(k === 'estilo' || Number.isFinite(f.ajustes[k]), 'sesión #' + i + ': ajuste que no es número');
    }
    for (const c of s.canciones) assert.ok(c.bytes === undefined || c.bytes.length <= S.MAX.midi, 'sesión #' + i + ': MIDI sin tope');
    // y se puede fusionar con lo que ya hay
    const u = seguro(function () { return S.fusionar({ favoritos: [], listas: [], presets: [] }, s, 5000); }, null, 'fusión de la sesión #' + i);
    assert.ok(u.ok, 'sesión #' + i + ': fusionar lanzó ' + (u.error && u.error.message));
  }
  assert.ok(buenas > 150, 'pocas sesiones que se lean (' + buenas + ')');
});

test('ajustes de la MilkDrop importados: variantes dañadas dan un error claro o ajustes dentro de rango', function () {
  const base = VP.serializar(VP.PRESETS);
  const r = R.azar(4242);
  let buenos = 0;
  for (let i = 0; i < 3000; i++) {
    const texto = R.mutarTexto(base, r, i);
    const res = seguro(VP.importar, texto, 'ajustes #' + i);
    if (!res.ok) continue;
    buenos++;
    for (const p of res.valor.presets) {
      for (const k of VP.CLAVES_NUMERICAS) assert.ok(Number.isFinite(p[k]) && p[k] >= VP.LIMITES[k].min && p[k] <= VP.LIMITES[k].max, 'ajustes #' + i + ': ' + k + ' fuera de rango');
      assert.ok(p.nombre.length > 0 && p.nombre.length <= 40 && !Array.from(p.nombre).some(function (c) { return c.charCodeAt(0) < 32 || c === '<' || c === '>'; }), 'ajustes #' + i + ': nombre sin sanear');
    }
  }
  assert.ok(buenos > 150, 'pocos ajustes que se lean (' + buenos + ')');
});

test('JSON hostil: números enormes, anidado profundo, claves peligrosas y tipos cambiados', function () {
  const textos = [
    '{"formato":"musica-infinita-sesion","version":1,"favoritos":' + '['.repeat(100000) + '}',
    JSON.stringify({ formato: 'musica-infinita-sesion', version: 1, favoritos: [{ id: 'a', semilla: 's', ajustes: { fidelidad: '@MAS@', tempo: '@MENOS@', contra: 'NaN' }, canciones: new Array(100000).fill('x') }] }).replace('"@MAS@"', '1e999').replace('"@MENOS@"', '-1e999'),
    JSON.stringify({ formato: 'musica-infinita-sesion', version: 1, favoritos: 'no soy una lista', listas: { a: 1 }, presets: 7, canciones: null, ajustes: [1, 2] }),
    '{"formato":"musica-infinita-sesion","version":1,"__proto__":{"polluted":1},"constructor":{"prototype":{"polluted":1}}}',
    JSON.stringify({ formato: 'musica-infinita-sesion', version: 1, canciones: [{ id: 'propio:a:1', midi: 'AAAA'.repeat(200000) }] }),
    JSON.stringify({ formato: 'musica-infinita-sesion', version: '1; DROP TABLE', favoritos: [] }),
  ];
  for (let i = 0; i < textos.length; i++) seguro(function (t) { return S.importarSesion(t, {}); }, textos[i], 'JSON hostil #' + i, 4000);
  assert.equal({}.polluted, undefined, 'la importación contaminó Object.prototype');
  assert.equal(Object.prototype.polluted, undefined);
  for (const t of ['[' + '['.repeat(100000), '{"a":'.repeat(50000), '"' + 'x'.repeat(5000000), 'null', '7', 'true']) {
    seguro(VP.importar, t, 'ajustes hostiles', 4000);
  }
});
