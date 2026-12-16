'use strict';

// Un cálculo corriente: 27 de enero de 1987, con su título, las nueve filas y sin error.

const assert = require('node:assert/strict');

/**
 * @param {{ pagina: object, paso: Function, llenar: Function, filas: Function }} c
 */
module.exports = async function calculoCorriente({ pagina, paso, llenar, filas }) {
  paso('un cálculo corriente: 27 de enero de 1987');
  await llenar(pagina, { dia: 27, mes: 1, anio: 1987, calendario: 'gregoriano' });
  await pagina.click('button[type=submit]');
  assert.equal(await pagina.isVisible('#resultado'), true);
  assert.equal(await pagina.textContent('#titulo'), '27 de enero de 1987 d. C. (gregoriano)');
  const f = await filas(pagina);
  assert.equal(f.length, 9);
  assert.equal(f[0][0], 'Sol');
  assert.equal(f[0][1], '♒ Acuario');
  assert.equal(await pagina.isHidden('#error'), true);
};
