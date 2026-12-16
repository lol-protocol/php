'use strict';

// Cámara del visor: límites compartidos por todos los gestos, y cada gesto con casos que se verifican a mano.

const test = require('node:test');
const assert = require('node:assert/strict');

const C = require('../../js/nucleo/camara.js');

const cerca = (a, b, tol = 1e-9) => Math.abs(a - b) < tol;

test('la vista inicial cae dentro de los límites', () => {
  assert.equal(C.limitarDistancia(C.VISTA_INICIAL.distancia), C.VISTA_INICIAL.distancia);
  assert.equal(C.limitarPitch(C.VISTA_INICIAL.pitch), C.VISTA_INICIAL.pitch);
});

test('limitarDistancia y limitarPitch sujetan al rango y se recuperan de valores que no son número', () => {
  assert.equal(C.limitarDistancia(0), C.DISTANCIA_MINIMA);
  assert.equal(C.limitarDistancia(1000), C.DISTANCIA_MAXIMA);
  assert.equal(C.limitarPitch(9), C.PITCH_MAXIMO);
  assert.equal(C.limitarPitch(-9), -C.PITCH_MAXIMO);
  for (const roto of [NaN, Infinity, -Infinity, undefined]) {
    assert.equal(C.limitarDistancia(roto), C.VISTA_INICIAL.distancia, String(roto));
    assert.equal(C.limitarPitch(roto), C.VISTA_INICIAL.pitch, String(roto));
  }
});

test('el pitch máximo es menor que 90°: la vista no da la vuelta por los polos', () => {
  assert.ok(C.PITCH_MAXIMO < Math.PI / 2);
});

test('girarPorArrastre: a la derecha suma yaw, hacia abajo suma pitch, y el pitch se sujeta', () => {
  const v = C.girarPorArrastre({ yaw: 0, pitch: 0, distancia: 3 }, 100, 50);
  assert.ok(cerca(v.yaw, 0.8) && cerca(v.pitch, 0.4));
  assert.equal(v.distancia, 3, 'arrastrar no cambia la distancia');
  assert.equal(C.girarPorArrastre({ yaw: 0, pitch: 1.4, distancia: 3 }, 0, 500).pitch, C.PITCH_MAXIMO);
});

test('pixelesDeRueda: las líneas y las páginas se llevan a píxeles (Firefox daba ±3 y el zoom no se movía)', () => {
  assert.equal(C.pixelesDeRueda(100, 0), 100);
  assert.equal(C.pixelesDeRueda(3, 1), 48, 'tres líneas = 48 px');
  assert.equal(C.pixelesDeRueda(1, 2), 240, 'una página se recorta al tope');
  assert.equal(C.pixelesDeRueda(100000, 0), 240, 'un salto enorme se recorta');
  assert.equal(C.pixelesDeRueda(-100000, 0), -240);
  assert.equal(C.pixelesDeRueda(NaN, 0), 0);
});

test('distanciaPorRueda: hacia ti aleja, hacia fuera acerca, y una rueda en líneas da casi lo mismo que en píxeles', () => {
  assert.ok(C.distanciaPorRueda(3, 100, 0) > 3);
  assert.ok(C.distanciaPorRueda(3, -100, 0) < 3);
  assert.ok(cerca(C.distanciaPorRueda(3, 3, 1), C.distanciaPorRueda(3, 48, 0)), 'tres líneas = 48 px');
  assert.equal(C.distanciaPorRueda(C.DISTANCIA_MAXIMA, 100, 0), C.DISTANCIA_MAXIMA);
  assert.equal(C.distanciaPorRueda(C.DISTANCIA_MINIMA, -100, 0), C.DISTANCIA_MINIMA);
});

test('distanciaPorPellizco: separar los dedos acerca, juntarlos aleja, y respeta los límites', () => {
  assert.ok(cerca(C.distanciaPorPellizco(4, 100, 200), 2), 'el doble de separación = la mitad de distancia');
  assert.ok(cerca(C.distanciaPorPellizco(4, 100, 50), 8), 'la mitad de separación = el doble de distancia');
  assert.equal(C.distanciaPorPellizco(4, 100, 100), 4, 'sin cambio de separación, no hay cambio');
  assert.equal(C.distanciaPorPellizco(4, 100, 10000), C.DISTANCIA_MINIMA);
  assert.equal(C.distanciaPorPellizco(4, 100, 1), C.DISTANCIA_MAXIMA);
});

test('distanciaPorPellizco: una separación de cero o rota no da NaN ni Infinity', () => {
  for (const mala of [0, -5, NaN, undefined]) {
    assert.equal(C.distanciaPorPellizco(4, 100, mala), 4, `actual ${mala}`);
    assert.equal(C.distanciaPorPellizco(4, mala, 100), 4, `inicial ${mala}`);
  }
});

test('accionDeTecla: las teclas de la vista hacen algo y las demás devuelven null (no se traga Tab)', () => {
  for (const t of ['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', '+', '=', '-', '_', 'Home', '0']) {
    assert.notEqual(C.accionDeTecla(t), null, t);
  }
  for (const t of ['Tab', 'Enter', ' ', 'a', 'Escape', 'Shift', 'F5']) {
    assert.equal(C.accionDeTecla(t), null, t);
  }
});

test('aplicarAccion: las flechas giran en el mismo sentido que el arrastre', () => {
  const v0 = { yaw: 0, pitch: 0, distancia: 3 };
  assert.ok(C.aplicarAccion(v0, C.accionDeTecla('ArrowRight')).yaw > 0, 'derecha = como arrastrar a la derecha');
  assert.ok(C.aplicarAccion(v0, C.accionDeTecla('ArrowLeft')).yaw < 0);
  assert.ok(C.aplicarAccion(v0, C.accionDeTecla('ArrowDown')).pitch > 0, 'abajo = como arrastrar hacia abajo');
  assert.ok(C.aplicarAccion(v0, C.accionDeTecla('ArrowUp')).pitch < 0);
  assert.ok(C.aplicarAccion(v0, C.accionDeTecla('+')).distancia < 3, '+ acerca');
  assert.ok(C.aplicarAccion(v0, C.accionDeTecla('-')).distancia > 3, '- aleja');
});

test('aplicarAccion: las teclas respetan los mismos límites que los demás gestos', () => {
  let v = { yaw: 0, pitch: 0, distancia: 3 };
  for (let i = 0; i < 100; i++) v = C.aplicarAccion(v, C.accionDeTecla('ArrowDown'));
  assert.equal(v.pitch, C.PITCH_MAXIMO);
  for (let i = 0; i < 100; i++) v = C.aplicarAccion(v, C.accionDeTecla('+'));
  assert.equal(v.distancia, C.DISTANCIA_MINIMA);
  for (let i = 0; i < 100; i++) v = C.aplicarAccion(v, C.accionDeTecla('-'));
  assert.equal(v.distancia, C.DISTANCIA_MAXIMA);
});

test('Inicio y 0 restablecen la vista, sin compartir el objeto de la vista inicial', () => {
  const v = C.aplicarAccion({ yaw: 5, pitch: 1, distancia: 9 }, C.accionDeTecla('Home'));
  assert.deepEqual(v, C.VISTA_INICIAL);
  v.yaw = 99;
  assert.notEqual(C.VISTA_INICIAL.yaw, 99, 'modificar el resultado no debe alterar la vista inicial');
  assert.deepEqual(C.aplicarAccion({ yaw: 1, pitch: 1, distancia: 5 }, C.accionDeTecla('0')), C.VISTA_INICIAL);
});
