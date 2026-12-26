'use strict';

// Lo que rodea a la fecha: planetas retrógrados, lunas, eclipses, solsticios y equinoccios, y ángulos.

const assert = require('node:assert/strict');

/**
 * @param {{ pagina: object, paso: Function, llenar: Function, filas: Function }} c
 */
module.exports = async function cielo({ pagina, paso, llenar, filas }) {
  paso('lunas, estaciones, ángulos y retrógrados: 15 de agosto de 2024');
  await llenar(pagina, { dia: 15, mes: 8, anio: 2024, era: 'dC', calendario: 'gregoriano', hora: '', zona: 0, sistema: 'tropical' });
  await pagina.click('button[type=submit]');
  assert.equal((await filas(pagina))[2][0], 'Mercurio retrógrado');
  assert.equal(await pagina.locator('#lunas li').count(), 4);
  assert.equal(await pagina.locator('#estaciones li').count(), 4);
  const eclipses = await pagina.locator('#eclipses li').allTextContents();
  assert.equal(eclipses.length, 4);
  assert.ok(eclipses.some((t) => t.startsWith('Eclipse de Sol anterior, total: 8 de abril de 2024')), eclipses.join(' | '));
  assert.ok(await pagina.locator('#angulos li').count() > 0);

  paso('con un error, las listas se esconden y vuelven con la fecha siguiente');
  await llenar(pagina, { dia: 31, mes: 2 });
  await pagina.click('button[type=submit]');
  assert.equal(await pagina.isHidden('#cielo'), true);
  await llenar(pagina, { dia: 1 });
  await pagina.click('button[type=submit]');
  assert.equal(await pagina.isVisible('#cielo'), true);
};
