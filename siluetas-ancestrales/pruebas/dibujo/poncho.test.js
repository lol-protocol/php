// Los flecos del poncho: solo salen si se piden y cuelgan de su borde, que baja hasta la punta.
import test from 'node:test';
import assert from 'node:assert/strict';
import { generarPersona, renderizar } from '../../src/index.js';
import { medidas } from '../../src/figura/cuerpo/cuerpo.js';
import { yLargo } from '../../src/ropa/plantillas/medidas.js';
import { poncho } from '../../src/ropa/plantillas/poncho.js';

const colores = { principal: '#884422', secundario: '#ccbb99', ribete: '#224466', detalle: '#ddaa33' };
const M = medidas(generarPersona({ semilla: 3, edad: 30 }).cuerpo);
const detalles = (params) => poncho(M, params, colores, {}).detalles.map((x) => x.d);

test('sin pedirlos, el poncho no lleva flecos', () => {
  assert.deepEqual(detalles({}), detalles({ flecos: false }));
  assert.ok(detalles({ flecos: true }).length > detalles({}).length + 6);
});

test('los flecos siguen el borde: arriba en los lados y abajo en la punta', () => {
  for (const punta of [0.03, 0.08]) {
    const hilos = detalles({ flecos: true, punta }).slice(detalles({ punta }).length).map((d) => d.match(/-?[\d.]+/g).map(Number));
    const yH = yLargo(M, 'cadera'), alturas = hilos.map((h) => h[1]);
    assert.ok(Math.abs(alturas[0] - (yH - 1)) < 0.5 && Math.abs(alturas.at(-1) - (yH - 1)) < 0.5);
    const centro = hilos.reduce((a, b) => (Math.abs(b[0] - M.cx) < Math.abs(a[0] - M.cx) ? b : a));
    assert.ok(Math.abs(centro[1] - (yH + M.H * punta - 1)) < M.H * 0.006, `${centro[1]}`);
    const mitad = Math.floor(alturas.length / 2);
    for (let i = 1; i < mitad; i++) assert.ok(alturas[i] >= alturas[i - 1] - 0.01, 'el borde baja hacia el centro');
  }
});

test('un poncho con flecos se dibuja de frente y de espalda', () => {
  const prendas = (params) => [{ id: 'x', nombre: 'Poncho', ranura: 'capa', plantilla: 'poncho', params, colores }];
  for (const vista of ['frente', 'espalda']) {
    const svg = (params) => renderizar(generarPersona({ semilla: 3, vista, prendas: prendas(params) }));
    assert.ok(svg({ flecos: true }).length > svg({}).length);
  }
});
