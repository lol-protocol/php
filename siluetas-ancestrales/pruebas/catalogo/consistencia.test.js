// Lo que antes se ignoraba o se contaba mal en silencio: opciones mal escritas, textos de años negativos, ropa a medida y programas de bin/.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { mkdtempSync, readdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { generarFamilia, generarPaleta, generarPersona, generarPersonaConRopaNueva, renderizar, textoDeAnio } from '../../src/index.js';

const RAIZ = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const correr = (programa, args, env = {}) => spawnSync('node', [join(RAIZ, 'bin', programa), ...args], { encoding: 'utf8', maxBuffer: 1e8, env: { ...process.env, ...env } });

test('un nombre de opción mal escrito falla con una sugerencia, también en la biblioteca', () => {
  assert.throws(() => generarPersona({ sexoo: 'f' }), /Opción desconocida: «sexoo» \(¿quisiste decir «sexo»\?\)/);
  assert.throws(() => generarFamilia({ generacion: 2 }), /Opción desconocida: «generacion»/);
});

test('las opciones que admite el validador son las que declara index.d.ts', () => {
  const tipos = readFileSync(join(RAIZ, 'src', 'index.d.ts'), 'utf8').match(/export interface OpcionesPersona \{([\s\S]*?)\n\}/)[1];
  const declaradas = [...tipos.matchAll(/^ {2}(\w+)\?:/gm)].map((m) => m[1]).sort();
  let mensaje = '';
  try { generarPersona({ zzzzzzzzzz: 1 }); } catch (e) { mensaje = e.message; }
  assert.deepEqual(mensaje.match(/Opciones: (.*)\.$/)[1].split(', ').sort(), declaradas);
});

test('renderizar y generarPaleta rechazan valores que no existen', () => {
  const p = generarPersona({ semilla: 1 });
  assert.throws(() => renderizar(p, { detalle: 'altoo' }), /Detalle no válido/);
  assert.throws(() => renderizar(p, { contorno: 'grueso' }), /Contorno no válido/);
  assert.throws(() => renderizar(p, { vista: 'lado' }), /Vista no válida/);
  assert.throws(() => generarPaleta({ esquema: 'xx' }), /Esquema no válido/);
  assert.throws(() => generarPaleta({ base: 'rojo' }), /Color base no válido/);
});

test('los años anteriores a nuestra era se leen igual en todas partes', () => {
  assert.equal(textoDeAnio(-300), '300 a. C.');
  assert.equal(textoDeAnio(1900), '1900');
  const { avisos } = generarPersona({ etnia: 'maya', anio: -3000, semilla: 1 });
  assert.match(avisos.join(' '), /300 a\. C\./);
  assert.doesNotMatch(avisos.join(' '), /-\d/);
});

test('con ropa propia o inventada no se dice que lleva el atuendo del catálogo', () => {
  const prendas = generarPersona({ semilla: 1 }).prendas.slice(0, 1);
  const propia = generarPersona({ semilla: 1, prendas });
  assert.equal(propia.titulo, 'Vestuario a medida');
  assert.ok(propia.descripcion.includes(prendas[0].nombre));
  const nueva = generarPersonaConRopaNueva({ semilla: 1, etnia: 'mapuche', anio: 1200 });
  assert.ok(!nueva.estimaciones.some((t) => t.startsWith('Atuendo:')), nueva.estimaciones.join('|'));
  assert.deepEqual(nueva.avisos, []);
});

test('una etnia repetida cuenta una vez, con los pesos sumados', () => {
  assert.deepEqual(generarPersona({ etnia: 'maya,nahua,maya' }).etnia.map((e) => [e.id, e.peso]), [['maya', 0.67], ['nahua', 0.33]]);
});

test('el árbol de una sola generación lo dice en singular', () => {
  assert.equal(generarFamilia({ generaciones: 1, detalle: 'minimo' }).titulo, 'Árbol de ascendencia de 1 generación');
});

test('generar.js no ignora opciones que no tendrían efecto', () => {
  for (const [args, error] of [
    [['--cantidad', '5'], /--cantidad solo sirve con --hoja/],
    [['--agrupar', 'region'], /--agrupar solo sirve con --hoja/],
    [['--linaje', 'x.json'], /--linaje solo sirve con --familia/],
    [['--esquema', 'triada'], /--esquema solo sirve con --nueva o --estilo/],
    [['--hoja', '--avisos'], /--avisos no funciona con --hoja/],
    [['--pose', 'firme', '--manos', 'juntas'], /no se combina/],
    [['--sexo', 'f', '--sexo', 'm'], /Opción repetida: --sexo/],
    [['--edad', 'treinta'], /--edad debe ser un número/],
  ]) {
    const r = correr('generar.js', args);
    assert.equal(r.status, 2, args.join(' '));
    assert.match(r.stderr, error);
    assert.equal(r.stdout, '');
  }
  assert.match(correr('generar.js', ['--estilo', 'festivo']).stdout, /<title>Ropa nueva \(festivo\)/); // igual que generarSVG
  const sinPiel = correr('generar.js', ['--familia', '--generaciones', '1']).stdout;
  assert.notEqual(correr('generar.js', ['--familia', '--generaciones', '1', '--piel', '#112233']).stdout, sinPiel, '--familia ignora --piel');
});

test('cobertura.js, exportar.js y construir.js rechazan una opción mal escrita o sin valor', () => {
  assert.match(correr('cobertura.js', ['--estdo', 'rojo']).stderr, /Opción desconocida: --estdo \(¿quisiste decir «--estado»\?\)/);
  assert.match(correr('cobertura.js', ['--desde', '1900', '--hasta', '1800']).stderr, /no puede ser mayor/);
  assert.match(correr('exportar.js', ['a.svg', 'b.png', '--ancho']).stderr, /Falta el valor de --ancho/);
  const r = correr('construir.js', ['--comprobr']);
  assert.equal(r.status, 2);
  assert.match(r.stderr, /«--comprobar»/);
});

test('exportar.js, si el navegador falla, no deja su carpeta temporal ni da por bueno un archivo anterior', () => {
  const dir = mkdtempSync(join(tmpdir(), 'consistencia-'));
  try {
    const salida = join(dir, 'viejo.png');
    writeFileSync(salida, 'anterior');
    const r = correr('exportar.js', [join(RAIZ, 'ejemplos', 'roma-senador.svg'), salida], { CHROMIUM: '/bin/false', TMPDIR: dir });
    assert.equal(r.status, 2);
    assert.match(r.stderr, /Chromium no generó/);
    assert.deepEqual(readdirSync(dir), ['viejo.png']);
    assert.equal(readFileSync(salida, 'utf8'), 'anterior');
  } finally { rmSync(dir, { recursive: true, force: true }); }
});
