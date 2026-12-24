'use strict';

// El selector «Nombres en»: cambia la tabla sin volver a calcular, y no aparece si astros-3d/ no está al lado.

const assert = require('node:assert/strict');

/**
 * @param {{ navegador: object, abrir: Function, paso: Function }} c
 */
module.exports = async function nombres({ navegador, abrir, paso }) {
  paso('los nombres de los astros en otro idioma, con el español al lado');
  const contexto = await navegador.newContext();
  const { pagina, errores } = await abrir(contexto);
  const primero = '#cuerpos tr:nth-child(3) th';
  assert.equal(await pagina.locator('#idioma option').count(), 30);
  await pagina.click('button[type=submit]');
  assert.match(await pagina.textContent(primero), /^Mercurio( |$)/);
  await pagina.selectOption('#idioma', 'ja');
  assert.match(await pagina.textContent(primero), /^水星 \(Mercurio\)/);
  assert.equal(await pagina.getAttribute(primero + ' a', 'lang'), 'ja');
  await pagina.click('button[type=submit]');
  assert.match(await pagina.textContent(primero), /^水星 \(Mercurio\)/, 'el idioma sigue al volver a calcular');
  assert.equal(await pagina.evaluate(() => localStorage.length), 0);
  assert.deepEqual(errores, []);
  await contexto.close();

  paso('sin astros-3d/ al lado, el selector no aparece y la página calcula igual');
  const aislado = await navegador.newContext();
  await aislado.route('**/astros-3d/**', (ruta) => ruta.abort());
  const { pagina: sola } = await abrir(aislado);
  await sola.click('button[type=submit]');
  assert.equal(await sola.isHidden('#idioma-campo'), true);
  assert.match(await sola.textContent(primero), /^Mercurio( |$)/);
  await aislado.close();
};
