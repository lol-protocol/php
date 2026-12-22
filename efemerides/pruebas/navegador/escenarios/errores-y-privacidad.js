'use strict';

// Los errores (con role=alert, que esconden el resultado) y que nada salga de la máquina: sin peticiones, sin consola con errores y sin guardar nada.

const assert = require('node:assert/strict');

/**
 * @param {{ pagina: object, paso: Function, llenar: Function, peticiones: string[], errores: string[] }} c
 */
module.exports = async function erroresYPrivacidad({ pagina, paso, llenar, peticiones, errores }) {
  paso('los errores se muestran con role=alert y esconden el resultado');
  await llenar(pagina, { anio: 1900, mes: 2, dia: 29, calendario: 'gregoriano' });
  await pagina.click('button[type=submit]');
  assert.equal(await pagina.isVisible('#error'), true);
  assert.match(await pagina.textContent('#error'), /no existe/);
  assert.equal(await pagina.isHidden('#resultado'), true);
  await llenar(pagina, { anio: '' }); // un campo numérico no deja escribir letras
  await pagina.click('button[type=submit]');
  assert.match(await pagina.textContent('#error'), /número entero/);

  paso('una hora o una zona que el campo no entiende da un error, no un cálculo sin ella');
  await llenar(pagina, { anio: 1987, mes: 1, dia: 27 });
  for (const [id, escrito, mensaje] of [['hora', '14e', /Escribe la hora/], ['zona', '-5e', /Escribe la diferencia con UT/]]) {
    const antes = await pagina.inputValue('#' + id);
    await pagina.fill('#' + id, '');
    await pagina.focus('#' + id);
    await pagina.keyboard.type(escrito);
    await pagina.click('button[type=submit]');
    assert.match(await pagina.textContent('#error'), mensaje);
    assert.equal(await pagina.isHidden('#resultado'), true);
    await pagina.fill('#' + id, antes);
  }
  await pagina.click('button[type=submit]');
  assert.equal(await pagina.isVisible('#resultado'), true, 'al corregirlo vuelve a calcular');

  paso('nada sale de la máquina y la consola queda limpia');
  assert.deepEqual(peticiones, []);
  assert.deepEqual(errores, []);
  const guardado = await pagina.evaluate(() => ({ local: localStorage.length, sesion: sessionStorage.length, cookies: document.cookie }));
  assert.deepEqual(guardado, { local: 0, sesion: 0, cookies: '' });
};
