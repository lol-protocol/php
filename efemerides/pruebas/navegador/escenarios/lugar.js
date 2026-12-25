'use strict';

// El lugar opcional: la salida y la puesta del Sol, y que las coordenadas no acaben en la dirección ni guardadas.

const assert = require('node:assert/strict');

/**
 * @param {{ pagina: object, paso: Function, llenar: Function }} c
 */
module.exports = async function lugar({ pagina, paso, llenar }) {
  paso('con latitud y longitud, sale la hora del Sol; sin ellas, la línea se esconde');
  const direccion = pagina.url();
  await llenar(pagina, { dia: 20, mes: 3, anio: 2024, era: 'dC', calendario: 'gregoriano', hora: '', zona: -5, latitud: 0, longitud: -75 });
  await pagina.click('button[type=submit]');
  assert.equal(await pagina.textContent('#sol'), 'Ese día el Sol sale a las 6:04 y se pone a las 18:11.');
  assert.equal(pagina.url(), direccion);

  paso('tecleado con coma, como lo pide la ayuda, el número no pierde la coma');
  for (const [id, escrito] of [['latitud', '4,7'], ['longitud', '−74,1']]) {
    await pagina.fill('#' + id, '');
    await pagina.locator('#' + id).pressSequentially(escrito);
    assert.equal(await pagina.inputValue('#' + id), escrito);
  }
  await pagina.click('button[type=submit]');
  assert.match(await pagina.textContent('#sol'), /sale a las 6:/);

  paso('el día tecleado con coma se rechaza en vez de perderla');
  const dia = await pagina.inputValue('#dia');
  await pagina.fill('#dia', '');
  await pagina.locator('#dia').pressSequentially('2,7');
  await pagina.click('button[type=submit]');
  assert.match(await pagina.textContent('#error'), /El día debe ser/);
  await pagina.fill('#dia', dia);

  await llenar(pagina, { longitud: '' });
  await pagina.click('button[type=submit]');
  assert.match(await pagina.textContent('#error'), /hacen falta la latitud y la longitud/);

  await llenar(pagina, { latitud: '', zona: 0 });
  await pagina.click('button[type=submit]');
  assert.equal(await pagina.isHidden('#sol'), true);
};
