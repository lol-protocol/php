'use strict';

// Si el navegador pierde el contexto WebGL, el visor avisa y, al restaurarlo, vuelve a dibujar solo.

const assert = require('node:assert/strict');

module.exports = async function contextoPerdido({ pagina, errores, capturar, medir, paso }) {
  paso('contexto perdido: avisa y se recupera');
  await pagina.click('#lista-astros button[data-id="saturno"]');
  await pagina.evaluate(() => {
    window.__perderContexto = document.getElementById('escena').getContext('webgl2').getExtension('WEBGL_lose_context');
    window.__perderContexto.loseContext();
  });
  await pagina.waitForFunction(() => !document.getElementById('aviso').hidden);
  assert.match(await pagina.textContent('#aviso'), /perdió el contexto/);

  await pagina.evaluate(() => window.__perderContexto.restoreContext());
  await pagina.waitForFunction(() => document.getElementById('aviso').hidden);
  const { png } = await capturar(pagina);
  const { colores, fraccion } = await medir(pagina, png);
  assert.ok(colores > 30 && fraccion > 0.03, 'después de restaurar el contexto el lienzo no dibuja el astro');
  assert.deepEqual(errores, [], 'errores de consola');
};
