'use strict';

// Los enlaces: la dirección abre el astro que nombra, elegir otro la cambia, y la ficha enlaza a efemerides/.

const assert = require('node:assert/strict');

module.exports = async function enlaces({ contexto, abrir, paso }) {
  paso('enlaces: #marte abre Marte, y elegir otro astro cambia la dirección');
  const { pagina, errores } = await abrir(contexto, '#marte');
  const titulo = () => pagina.textContent('#ficha h2');
  const fragmento = () => pagina.evaluate(() => window.location.hash);
  assert.equal(await titulo(), 'Marte');
  await pagina.click('#lista-astros button[data-id="venus"]');
  assert.equal(await fragmento(), '#venus');
  await pagina.evaluate(() => { window.location.hash = '#luna'; });
  await pagina.waitForFunction(() => document.querySelector('#ficha h2').textContent === 'Luna');
  await pagina.evaluate(() => { window.location.hash = '#vulcano'; });
  await pagina.waitForTimeout(100);
  assert.equal(await titulo(), 'Luna', 'un id que no existe no cambia el astro');

  paso('enlaces: la Luna enlaza a efemerides/ y dice dónde se ve ahora; la Tierra, no');
  assert.match(await pagina.textContent('#ficha .hoy'), /^Ahora, visto desde la Tierra: \d+(,\d)?° de \S+.* \(.+\)\. Zodiaco tropical/);
  assert.match(await pagina.locator('#ficha a').evaluate((a) => a.href), /\/efemerides\/index\.html$/);
  await pagina.click('#lista-astros button[data-id="tierra"]');
  assert.equal(await pagina.locator('#ficha a').count(), 0);
  assert.equal(await pagina.locator('#ficha .hoy').count(), 0);
  await pagina.click('#lista-astros button[data-id="sol"]');
  await pagina.click('#ficha a');
  await pagina.waitForSelector('h1:has-text("Efemérides")');
  assert.deepEqual(errores, [], 'errores de consola');
  await pagina.close();
};
