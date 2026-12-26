// Un .svg suelto lo lee un analizador XML, más exigente que el HTML de una página: un atributo sin valor (`<g data-x>`) o un id
// repetido hace que el archivo no se abra. Aquí se revisa con rigor todo lo que el generador escribe.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync, readdirSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { join, dirname } from 'node:path';
import { generarSVG, generarFamilia, generarHoja, ATUENDOS } from '../../src/index.js';
import { comprobarXml } from '../ayuda.js';

const DIR = join(dirname(fileURLToPath(import.meta.url)), '..', '..', 'ejemplos');

test('el comprobador de XML rechaza lo que un analizador XML rechazaría', () => {
  const base = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10">';
  assert.doesNotThrow(() => comprobarXml(`${base}<g id="a"><path d="M0 0L1 1"/></g></svg>`));
  assert.throws(() => comprobarXml(`${base}<g data-x></g></svg>`), /mal formada/);
  assert.throws(() => comprobarXml(`${base}<g a="1" a="2"></g></svg>`), /atributo repetido/);
  assert.throws(() => comprobarXml(`${base}<g id="a"/><g id="a"/></svg>`), /ids repetidos/);
  assert.throws(() => comprobarXml(`${base}<use href="#nada"/></svg>`), /no existe/);
  assert.throws(() => comprobarXml(`${base}<title>a & b</title></svg>`), /sin escapar/);
  assert.throws(() => comprobarXml(`${base}<g></svg>`), /cierre inesperado/);
  assert.throws(() => comprobarXml(`${base}</svg><svg/>`), /raíz/);
  assert.doesNotThrow(() => comprobarXml(`${base}<title>a &amp; b</title></svg>`));
});

test('todos los ejemplos commiteados son XML válido, con ids únicos y referencias que existen', () => {
  const archivos = readdirSync(DIR).filter((f) => f.endsWith('.svg'));
  assert.ok(archivos.length > 50);
  for (const f of archivos) comprobarXml(readFileSync(join(DIR, f), 'utf8'), f);
});

test('el SVG de cada combinación de vista, pose y manos es XML válido', () => {
  const poses = [undefined, 'firme', 'infantil', 'mayor', 'segun-edad', { manos: 'juntas' }, { manos: 'plegaria' }, { manos: 'cruzados' }, { manos: 'jarras' }, { manos: 'espalda' }, { manos: 'muneca' }, { manos: 'pecho' }, { manos: 'abiertas' }, { manos: 'pensativo' }, { brazoLibre: 'menton' }, { brazoLibre: 'visera' }, { brazoLibre: 'extendido' }, { brazoLibre: 'espalda' }, { brazoLibre: 'pecho' }, { brazoLibre: 'cintura' }, { brazoLibre: 'bolsillo' }, { saludoEstilo: 'alto' }];
  let n = 0;
  for (const vista of ['frente', 'espalda']) for (const pose of poses) for (const saludo of ['derecha', 'izquierda', 'ninguno']) for (const detalle of ['minimo', 'medio', 'alto']) {
    comprobarXml(generarSVG({ semilla: ++n, vista, pose, saludo, detalle, edad: 6 + (n % 80), sexo: n % 2 ? 'f' : 'm' }), `${vista}/${JSON.stringify(pose)}/${saludo}/${detalle}`);
  }
});

test('el SVG de cada atuendo del catálogo (de frente y de espalda) y el árbol de ascendencia son XML válido', () => {
  for (const a of ATUENDOS) for (const vista of ['frente', 'espalda']) comprobarXml(generarSVG({ atuendo: a.id, vista, semilla: 3, detalle: 'minimo', sexo: a.sexo }), `${a.id}/${vista}`);
  comprobarXml(generarFamilia({ semilla: 2, generaciones: 3, detalle: 'minimo' }).svg, 'familia');
});

test('el texto de quien usa la biblioteca no rompe el SVG: controles, medios emojis y nombres vacíos', () => {
  const raro = '<a>&"\u0000\u0007\uD800 Ana 👩';
  for (const svg of [generarHoja({ personas: 1, titulo: raro }).svg, generarFamilia({ generaciones: 2, linaje: { nombre: raro } }).svg]) {
    comprobarXml(svg);
    assert.doesNotMatch(svg, /[\u0000-\u0008\u000B\u000C\u000E-\u001F]|\p{Cs}/u);
    assert.match(svg, /Ana 👩/);
  }
  assert.equal(generarFamilia({ generaciones: 2, linaje: { nombre: '' } }).personas[0].rol, 'Persona');
});
