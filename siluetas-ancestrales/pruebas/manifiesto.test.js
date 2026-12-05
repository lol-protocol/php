// manifiesto.tsv: una fila por archivo, con las columnas completas, y al día con lo que hay en la carpeta (bin/manifiesto.js).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync, existsSync } from 'node:fs';
import { spawnSync } from 'node:child_process';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { generar, COLUMNAS } from '../bin/manifiesto.js';

const RAIZ = join(dirname(fileURLToPath(import.meta.url)), '..');
const filas = () => readFileSync(join(RAIZ, 'manifiesto.tsv'), 'utf8').split('\n').slice(0, -1).map((l) => l.split('\t'));

test('manifiesto.tsv está al día con la carpeta (corre `node bin/manifiesto.js` si falla)', () => {
  const r = spawnSync('node', [join(RAIZ, 'bin', 'manifiesto.js'), '--comprobar'], { encoding: 'utf8' });
  assert.equal(r.status, 0, r.stderr);
});

test('cada fila tiene todas las columnas, el archivo existe y todos tienen descripción', () => {
  const [cab, ...datos] = filas();
  assert.deepEqual(cab, COLUMNAS);
  assert.ok(datos.length > 100);
  const rutas = new Set();
  for (const f of datos) {
    assert.equal(f.length, COLUMNAS.length, f[0]);
    const o = Object.fromEntries(COLUMNAS.map((c, i) => [c, f[i]]));
    assert.ok(existsSync(join(RAIZ, o.ruta)), `no existe ${o.ruta}`);
    assert.ok(!rutas.has(o.ruta), `repetido ${o.ruta}`);
    rutas.add(o.ruta);
    assert.notEqual(o.que_hace, '(sin descripción)', `falta la descripción de ${o.ruta}`);
    assert.equal(Number(o.loc_total), Number(o.loc_codigo) + Number(o.loc_comentarios) + Number(o.loc_vacias), `las líneas de ${o.ruta} no suman`);
    assert.ok(['sí', 'no'].includes(o.tiene_comentarios) && ['sí', 'no'].includes(o.datos_en_duro) && ['sí', 'no'].includes(o.generado));
    assert.match(o.calidad, /^[-1-5]$/);
  }
  assert.ok(rutas.has('src/svg.js') && rutas.has('README.md') && !rutas.has('manifiesto.tsv'));
});

test('las marcas y la calidad siguen las reglas documentadas', () => {
  const [, ...datos] = filas();
  const por = Object.fromEntries(datos.map((f) => [f[0], Object.fromEntries(COLUMNAS.map((c, i) => [c, f[i]]))]));
  assert.equal(por['dist/siluetas-ancestrales.js'].generado, 'sí');
  assert.equal(por['dist/siluetas-ancestrales.js'].calidad, '-');
  assert.equal(por['src/datos/etnias.js'].datos_en_duro, 'sí');
  assert.match(por['src/datos/etnias.js'].marcas, /🗃️/);
  assert.equal(por['src/svg.js'].con_pruebas, 'sí');
  assert.match(por['src/prendas/falda.js'].notas_calidad, /sin comentario de cabecera/);
  assert.equal(por['package.json'].lenguaje, 'JSON');
});

test('generar() es determinista', () => {
  assert.equal(generar(), generar());
});
