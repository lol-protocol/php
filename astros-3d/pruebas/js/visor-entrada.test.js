'use strict';

// Los gestos de js/visor/entrada.js con un lienzo falso: qué punteros cuentan y cuándo hay pellizco.

const test = require('node:test');
const assert = require('node:assert/strict');

globalThis.AstrosCamara = require('../../js/nucleo/camara.js');
globalThis.AstrosVisor = globalThis.AstrosVisor || {};
require('../../js/visor/entrada.js');

function montar() {
  const oyentes = {};
  const canvas = { addEventListener: (tipo, f) => { oyentes[tipo] = f; }, setPointerCapture() {} };
  const estado = { ...globalThis.AstrosCamara.VISTA_INICIAL };
  const entrada = globalThis.AstrosVisor.entrada.conectarEntrada(canvas, estado, () => {});
  const enviar = (tipo, pointerId, x, y, button = 0) => oyentes[tipo]({ pointerId, clientX: x, clientY: y, button });
  return { estado, entrada, enviar };
}

test('el botón derecho no deja el puntero apretado ni mueve la vista', () => {
  const { estado, entrada, enviar } = montar();
  const antes = { ...estado };
  enviar('pointerdown', 1, 100, 100, 2);
  assert.equal(entrada.hayPunteros(), false);
  enviar('pointermove', 1, 200, 150);   // el menú se quedó con el «pointerup»
  assert.deepEqual(estado, antes);
});

test('el botón izquierdo gira la vista y al soltarlo no queda ningún puntero', () => {
  const { estado, entrada, enviar } = montar();
  const yaw = estado.yaw;
  enviar('pointerdown', 1, 100, 100);
  enviar('pointermove', 1, 160, 100);
  assert.notEqual(estado.yaw, yaw);
  assert.equal(entrada.hayPunteros(), true);
  enviar('pointerup', 1, 160, 100);
  assert.equal(entrada.hayPunteros(), false);
});

test('al levantar uno de tres dedos, los otros dos siguen acercando sin salto', () => {
  const { estado, enviar } = montar();
  enviar('pointerdown', 1, 100, 100);
  enviar('pointerdown', 2, 200, 100);
  enviar('pointerdown', 3, 150, 200);
  enviar('pointerup', 3, 150, 200);
  const distancia = estado.distancia;
  enviar('pointermove', 2, 200, 100);
  assert.equal(estado.distancia, distancia, 'sin mover los dedos, la distancia no cambia');
  enviar('pointermove', 2, 260, 100);
  assert.ok(estado.distancia < distancia, 'separar los dedos debe acercar');
});
