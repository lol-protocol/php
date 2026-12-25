// bin/exportar.js: PNG y PDF con Chromium sin interfaz. Las pruebas que lo necesitan se omiten si no hay navegador.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { mkdtempSync, readFileSync, rmSync, existsSync, readdirSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const RAIZ = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const EXPORTAR = join(RAIZ, 'bin', 'exportar.js');
const SVG = join(RAIZ, 'ejemplos', 'roma-senador.svg');
const correr = (...a) => spawnSync('node', [EXPORTAR, ...a], { encoding: 'utf8' });

const hayNavegador = !!process.env.CHROMIUM || (existsSync('/opt/pw-browsers') && readdirSync('/opt/pw-browsers').some((d) => d.startsWith('chromium'))) ||
  ['chromium', 'chromium-browser', 'google-chrome', 'google-chrome-stable'].some((n) => spawnSync(n, ['--version'], { stdio: 'ignore' }).status === 0);

test('exportar.js rechaza argumentos mal escritos con un mensaje claro', () => {
  const sinSalida = correr(SVG);
  assert.equal(sinSalida.status, 2);
  assert.match(sinSalida.stdout, /Uso:/);
  const raro = correr(SVG, 'x.png', '--anchoo', '5');
  assert.equal(raro.status, 2);
  assert.match(raro.stderr, /Opción desconocida: --anchoo/);
  assert.match(correr(SVG, 'x.gif').stderr, /\.png o \.pdf/);
  assert.match(correr(SVG, 'x.png', '--ancho', '3').stderr, /entre 50 y 8000/);
  assert.match(correr(SVG, 'x.png', '--fondo', 'rojo').stderr, /#rrggbb/);
  assert.match(correr('/no/existe.svg', 'x.png').stderr, /No se pudo leer/);
  assert.match(correr(join(RAIZ, 'package.json'), 'x.png').stderr, /no parece un SVG/);
});

test('exportar.js genera un PNG del ancho pedido y un PDF', { skip: !hayNavegador && 'no hay Chromium' }, () => {
  const dir = mkdtempSync(join(tmpdir(), 'exportar-'));
  try {
    const png = join(dir, 'a.png');
    const r = correr(SVG, png, '--ancho', '300');
    assert.equal(r.status, 0, r.stderr);
    const b = readFileSync(png);
    assert.equal(b.subarray(1, 4).toString(), 'PNG');
    assert.equal(b.readUInt32BE(16), 300); // ancho en la cabecera IHDR
    assert.equal(b.readUInt32BE(20), 500); // viewBox 600×1000
    const pdf = join(dir, 'a.pdf');
    assert.equal(correr(SVG, pdf, '--fondo', '#efe9dd').status, 0);
    assert.equal(readFileSync(pdf).subarray(0, 4).toString(), '%PDF');
  } finally { rmSync(dir, { recursive: true, force: true }); }
});
