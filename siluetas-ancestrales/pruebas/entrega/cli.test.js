// La línea de comandos: una opción mal escrita o sin valor es un error claro (antes se ignoraba y salía otra persona).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { fileURLToPath } from 'node:url';
import { join, dirname } from 'node:path';

const CLI = join(dirname(fileURLToPath(import.meta.url)), '..', '..', 'bin', 'generar.js');
const correr = (...args) => spawnSync('node', [CLI, ...args], { encoding: 'utf8', maxBuffer: 1e8 });

test('una opción desconocida falla con una sugerencia', () => {
  const r = correr('--sexoo', 'f');
  assert.equal(r.status, 2);
  assert.match(r.stderr, /Opción desconocida: --sexoo \(¿quisiste decir «--sexo»\?\)/);
  assert.equal(r.stdout, '');
  assert.match(correr('--zzzzzzzz').stderr, /Opción desconocida: --zzzzzzzz\. Usa --ayuda/);
});

test('una opción sin valor, o seguida de otra opción, falla en vez de tomar la otra como valor', () => {
  assert.match(correr('--sexo').stderr, /Falta el valor de --sexo/);
  assert.match(correr('--sexo', '--edad', '30').stderr, /Falta el valor de --sexo/);
  assert.match(correr('-o').stderr, /Falta el valor de -o/);
  assert.equal(correr('--sexo').status, 2);
});

test('un argumento suelto falla, y un número negativo sí vale como valor', () => {
  assert.match(correr('foo').stderr, /Argumento inesperado: "foo"/);
  const r = correr('--semilla', '2', '--anio', '-500');
  assert.equal(r.status, 0, r.stderr);
  assert.match(r.stdout, /^<svg /);
});

test('las opciones buenas siguen funcionando: SVG, familia, listados y ayuda', () => {
  assert.match(correr('--semilla', '3', '--compacto', '--vista', 'espalda', '--pose', 'infantil', '--edad', '8').stdout, /data-vista="espalda"/);
  assert.match(correr('--familia', '--generaciones', '2', '--detalle', 'minimo').stdout, /Árbol de ascendencia de 2 generaciones/);
  const hoja = correr('--hoja', '--cantidad', '3', '--columnas', '3', '--region', 'roma', '--anio', '100');
  assert.equal(hoja.status, 0, hoja.stderr);
  assert.match(hoja.stdout, /Hoja de contacto de 3 siluetas/);
  assert.match(correr('--hoja', '--cantidad', '99').stderr, /personas no válidas/);
  assert.match(correr('--hoja', '--cantidad', '2', '--nueva').stdout, /Ropa nueva/);
  assert.match(correr('--familia', '--generaciones', '2', '--estilo', 'festivo').stdout, /Ropa nueva \(festivo\)/);
  assert.match(correr('--hoja', '--avisos').stderr, /--avisos no funciona con --hoja/);
  assert.match(correr('--hoja', '--familia').stderr, /no van juntas/);
  for (const modo of ['--hoja', '--familia']) assert.ok(correr(modo, '--compacto').stdout.length < correr(modo).stdout.length, `${modo} ignora --compacto`);
  assert.match(correr('--listar', 'resumen').stdout, /^perfilesDeColor\t/);
  const ayuda = correr('--ayuda');
  assert.equal(ayuda.status, 0);
  assert.match(ayuda.stdout, /^Uso: node bin\/generar\.js/);
});

test('toda opción que la ayuda describe es aceptada por la línea de comandos', () => {
  const ayuda = correr('--ayuda').stdout;
  const nombres = [...new Set([...ayuda.matchAll(/--([a-z][a-z-]*)/g)].map((m) => m[1]))].filter((n) => !['ayuda', 'help'].includes(n));
  assert.ok(nombres.length > 30, `solo ${nombres.length} opciones en la ayuda`);
  for (const n of nombres) {
    // Sola: las opciones con valor responden «Falta el valor», las booleanas se ejecutan; ninguna debe ser «desconocida».
    assert.doesNotMatch(correr(`--${n}`).stderr, /Opción desconocida/, `--${n}`);
  }
});

test('un valor de opción inválido muestra el error del validador y sale con código 2', () => {
  const r = correr('--edad', '150');
  assert.equal(r.status, 2);
  assert.match(r.stderr, /^Error: Edad no válida: 150/);
});

test('la salida por una tubería llega entera, aunque pase de 64 KB', () => {
  for (const args of [['--hoja', '--cantidad', '20'], ['--familia']]) {
    const r = spawnSync('sh', ['-c', 'node "$@" | cat', 'sh', CLI, ...args], { encoding: 'utf8', maxBuffer: 1e8 });
    assert.ok(r.stdout.length > 65536, `${args[0]}: ${r.stdout.length}`);
    assert.ok(r.stdout.endsWith('</svg>\n'), `${args[0]} salió cortada en ${r.stdout.length}`);
  }
});

test('un linaje que no se puede leer, o que no es un objeto, dice qué archivo es y qué falla', () => {
  const dir = mkdtempSync(join(tmpdir(), 'linaje-'));
  try {
    const casos = [['{mal', /no es JSON válido/], ['null', /debe ser un objeto/], ['[]', /debe ser un objeto/]];
    for (const [contenido, mensaje] of casos) {
      const archivo = join(dir, 'linaje.json');
      writeFileSync(archivo, contenido);
      const r = correr('--familia', '--linaje', archivo);
      assert.equal(r.status, 2, contenido);
      assert.match(r.stderr, mensaje);
      assert.ok(r.stderr.includes(archivo));
    }
    const falta = correr('--familia', '--linaje', join(dir, 'no-existe.json'));
    assert.equal(falta.status, 2);
    assert.match(falta.stderr, /No se pudo leer/);
  } finally { rmSync(dir, { recursive: true, force: true }); }
});

test('una lista vacía es un error: antes se ignoraba y salía otra figura', () => {
  for (const args of [['--vestir', ','], ['--vestir', ''], ['--listar', ''], ['--colores', '']]) {
    const r = correr(...args);
    assert.equal(r.status, 2, args.join(' '));
    assert.equal(r.stdout, '');
  }
});

test('con --listar o --colores, una opción que se ignoraría es un error', () => {
  for (const args of [['--listar', 'atuendos', '-o', 'x.txt'], ['--listar', 'atuendos', '--edad', '4'], ['--colores', 'camisa-blanca', '--sexo', 'f'], ['--colores', 'camisa-blanca', '--listar', 'tintes']]) {
    const r = correr(...args);
    assert.equal(r.status, 2, args.join(' '));
    assert.match(r.stderr, /no funciona con --(listar|colores)/);
  }
  assert.equal(correr('--colores', 'camisa-blanca', '--anio', '1500').status, 0);
});
