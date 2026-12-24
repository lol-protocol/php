'use strict';

// Los números que se escriben en la página: coma o punto decimal, y el signo menos de un texto copiado.

const test = require('node:test');
const assert = require('node:assert/strict');
const { P, con } = require('./ayudas-pagina.js');

test('la coma y el punto dan lo mismo en la hora, la zona y el lugar', () => {
  const conComa = P.calcular(con({ hora: '14,5', zona: '-5,0', latitud: '4,7', longitud: '-74,1' }));
  const conPunto = P.calcular(con({ hora: '14.5', zona: '-5.0', latitud: '4.7', longitud: '-74.1' }));
  assert.equal(conComa.sol, conPunto.sol);
  assert.deepEqual(conComa.filas, conPunto.filas);
});

test('el signo «−» de un texto copiado vale como «-»', () => {
  const copiado = P.calcular(con({ zona: '−5', latitud: '4,7', longitud: '−74,1' }));
  const tecleado = P.calcular(con({ zona: '-5', latitud: '4,7', longitud: '-74,1' }));
  assert.equal(copiado.sol, tecleado.sol);
});

test('lo que no es un número da un error, no un cálculo con otro valor', () => {
  for (const escrito of ['14:30', '1,2,3', '1.000,5', '0x10', '1e3', 'Infinity', '-']) {
    assert.throws(() => P.calcular(con({ hora: escrito })), /Escribe la hora/, escrito);
  }
});
