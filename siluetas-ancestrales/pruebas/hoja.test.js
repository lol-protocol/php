// Hoja de contacto: la rejilla, las semillas de cada figura, las opciones comunes y las de cada una, los rótulos y los errores.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { generarHoja, generarPersona, PERSONAS_MAX, COLUMNAS_MAX } from '../src/index.js';

const figuras = (svg) => (svg.match(/<svg x="/g) ?? []).length;

test('una hoja trae una figura por persona, con su título, y 12 por defecto', () => {
  const h = generarHoja({ semilla: 3 });
  assert.equal(h.personas.length, 12);
  assert.equal(figuras(h.svg), 12);
  assert.match(h.svg, /<title>Hoja de contacto de 12 siluetas<\/title>/);
  assert.equal(generarHoja({ personas: 1 }).titulo, 'Hoja de contacto de 1 silueta');
  assert.equal(generarHoja({ personas: 5, titulo: 'Mi hoja' }).titulo, 'Mi hoja');
  assert.deepEqual(h.personas.map((p) => p.indice), Array.from({ length: 12 }, (_, i) => i + 1));
});

test('la rejilla reparte las figuras en filas y columnas', () => {
  const h = generarHoja({ personas: 7, columnas: 3 });
  assert.equal(h.columnas, 3);
  assert.equal(h.filas, 3);
  const auto = generarHoja({ personas: 12 });
  assert.equal(auto.columnas * auto.filas >= 12, true);
  assert.ok(auto.columnas >= auto.filas, 'la rejilla sale más ancha que alta');
  assert.equal(generarHoja({ personas: 2 }).columnas, 2);
  const [, ancho, alto] = h.svg.match(/viewBox="0 0 (\d+) (\d+)"/);
  assert.ok(Number(ancho) > 0 && Number(alto) > Number(ancho) * 0.5);
});

test('cada figura usa la semilla `${semilla}:${i}` y es la misma persona que generarPersona con esas opciones', () => {
  const h = generarHoja({ semilla: 'x', personas: 4, comun: { region: 'andes', anio: 1500 } });
  h.personas.forEach((p, i) => {
    const sola = generarPersona({ semilla: `x:${i + 1}`, region: 'andes', anio: 1500 });
    assert.equal(p.persona.atuendo, sola.atuendo);
    assert.equal(p.persona.edad, sola.edad);
    assert.equal(p.persona.region, 'andes');
  });
  assert.equal(generarHoja({ semilla: 5, personas: 6 }).svg, generarHoja({ semilla: 5, personas: 6 }).svg);
  assert.notEqual(generarHoja({ semilla: 5, personas: 6 }).svg, generarHoja({ semilla: 6, personas: 6 }).svg);
});

test('con una lista, cada objeto pisa las opciones comunes', () => {
  const h = generarHoja({ comun: { region: 'roma', anio: 100, sexo: 'm' }, personas: [{ edad: 8 }, { edad: 80 }, { atuendo: 'huaso', region: undefined, anio: 1850, sexo: 'm' }] });
  assert.equal(h.personas.length, 3);
  assert.match(h.personas[0].persona.atuendo, /^roma-nino$/);
  assert.match(h.personas[1].persona.atuendo, /^roma-mayor$/);
  assert.equal(h.personas[2].persona.atuendo, 'huaso');
});

test('los rótulos dicen el atuendo, y niño, anciano o mujer según la edad; sin etiquetas no hay textos de figura', () => {
  const h = generarHoja({ personas: [{ semilla: 1, sexo: 'f', edad: 7, region: 'roma' }, { semilla: 2, sexo: 'm', edad: 70, region: 'roma' }, { semilla: 3, sexo: 'f', edad: 30, region: 'roma' }] });
  assert.match(h.svg, />Niña, 7 años</);
  assert.match(h.svg, />Anciano, 70 años</);
  assert.match(h.svg, />Mujer, 30 años</);
  assert.match(h.svg, /Niña romana|Romana/);
  const sin = generarHoja({ personas: 2, etiquetas: false });
  assert.doesNotMatch(sin.svg, / años</);
  assert.ok(sin.svg.length < generarHoja({ personas: 2 }).svg.length);
});

test('el SVG está bien formado, sin scripts ni referencias externas, y los ids de las figuras no se pisan', () => {
  const svg = generarHoja({ semilla: 9, personas: 8, comun: { detalle: 'medio' } }).svg;
  assert.doesNotMatch(svg, /<script|href="http|NaN|undefined/);
  assert.equal(svg.split('<svg').length - 1, 9);
  assert.equal(svg.split('</svg>').length - 1, 9);
  const ids = [...svg.matchAll(/ id="([^"]+)"/g)].map((m) => m[1]);
  assert.equal(new Set(ids).size, ids.length, 'ids repetidos');
  // Dos figuras idénticas tampoco comparten ids, y cada referencia apunta a uno que existe.
  const gemelas = generarHoja({ personas: [{ semilla: 1 }, { semilla: 1 }, { semilla: 1 }], detalle: 'medio' }).svg;
  const suyos = [...gemelas.matchAll(/ id="([^"]+)"/g)].map((m) => m[1]);
  assert.equal(new Set(suyos).size, suyos.length, 'ids repetidos entre figuras idénticas');
  for (const [, ref] of gemelas.matchAll(/(?:url\(|href=")#([^")]+)/g)) assert.ok(suyos.includes(ref), `referencia rota: ${ref}`);
});

test('compacto da un SVG más liviano con las mismas figuras', () => {
  const normal = generarHoja({ personas: 3 }), liviana = generarHoja({ personas: 3, compacto: true });
  assert.ok(liviana.svg.length < normal.svg.length);
  assert.equal(figuras(liviana.svg), 3);
});

test('los errores dicen qué opción falla y cuál es el rango válido', () => {
  assert.throws(() => generarHoja({ personas: 0 }), /personas no válidas.*1 a 60/);
  assert.throws(() => generarHoja({ personas: PERSONAS_MAX + 1 }), /personas no válidas/);
  assert.throws(() => generarHoja({ personas: [] }), /personas no válidas/);
  assert.throws(() => generarHoja({ personas: 2.5 }), /personas no válidas/);
  assert.throws(() => generarHoja({ personas: [1] }), /personas\[0\] debe ser un objeto/);
  assert.throws(() => generarHoja({ columnas: 0 }), /columnas no válidas/);
  assert.throws(() => generarHoja({ columnas: COLUMNAS_MAX + 1 }), /columnas no válidas/);
  assert.throws(() => generarHoja({ detalle: 'enorme' }), /detalle no válido/);
  assert.throws(() => generarHoja({ comun: [] }), /comun debe ser un objeto/);
  assert.throws(() => generarHoja({ titulo: 5 }), /titulo debe ser un texto/);
  assert.throws(() => generarHoja({ etiquetas: 'si' }), /etiquetas debe ser true o false/);
  assert.throws(() => generarHoja({ personas: [{}, { atuendo: 'no-existe' }] }), /Figura 2: /);
});
