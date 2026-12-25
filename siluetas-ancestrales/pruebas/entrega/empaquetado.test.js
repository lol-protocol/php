import { test } from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import * as paquete from '../../src/index.js';

const { generarFamilia, generarHoja, generarPersona, generarSVG } = paquete;
const leer = (ruta) => readFileSync(fileURLToPath(new URL(ruta, import.meta.url)), 'utf8');

function cargarPaquete() {
  const ctx = vm.createContext({});
  vm.runInContext(leer('../../dist/siluetas-ancestrales.js'), ctx);
  return ctx.SiluetasAncestrales;
}

test('el paquete de un solo archivo exporta lo mismo que src/index.js, sin nada en undefined', () => {
  const S = cargarPaquete();
  assert.deepEqual(Object.keys(S).sort(), Object.keys(paquete).sort());
  for (const [nombre, valor] of Object.entries(paquete)) assert.equal(typeof S[nombre], typeof valor, nombre);
});

test('la hoja y la familia salen iguales del paquete y de src/, y el paquete también valida sus límites', () => {
  const S = cargarPaquete();
  assert.equal(S.generarHoja({ personas: 3 }).svg, generarHoja({ personas: 3 }).svg);
  assert.equal(S.generarFamilia({ generaciones: 2 }).svg, generarFamilia({ generaciones: 2 }).svg);
  assert.throws(() => S.generarFamilia({ generaciones: 6 }), /de 1 a 4/);
  assert.throws(() => S.generarHoja({ personas: 99 }), /de 1 a 60/);
});

test('dist/siluetas-ancestrales.js (sin módulos) da el mismo SVG que src/', () => {
  const S = cargarPaquete();
  for (const opc of [{ semilla: 1 }, { semilla: 99, region: 'andes' }, { semilla: 5, ropaNueva: true, estilo: 'festivo' }, { semilla: 8, atuendo: 'huaso', detalle: 'alto', rasgos: true }]) {
    assert.equal(S.generarSVG(opc), generarSVG(opc));
  }
  assert.deepEqual(JSON.parse(JSON.stringify(S.generarPersona({ semilla: 4 }))), JSON.parse(JSON.stringify(generarPersona({ semilla: 4 }))));
});

test('el paquete no trae import ni export', () => {
  assert.ok(!/^\s*(import|export)\s/m.test(leer('../../dist/siluetas-ancestrales.js')));
});
