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

test('el día y el año solo admiten dígitos: «2,7» no pasa a ser el 27', () => {
  for (const dia of ['2,7', '2.7', '0x1b', '1e1', '']) assert.throws(() => P.calcular(con({ dia })), /El día debe ser/, dia);
  for (const anio of ['1,987', '1.987', '0x10', '1e3', '-44']) assert.throws(() => P.calcular(con({ anio })), /Escribe el año/, anio);
});

test('el título escribe la hora como número, con coma', () => {
  for (const [escrito, leido] of [['.5', '0,5'], ['5.', '5'], ['14,50', '14,5'], [' 7 ', '7']]) {
    assert.ok(P.calcular(con({ hora: escrito })).titulo.endsWith(', a las ' + leido + ' h'), escrito);
  }
});
