'use strict';

// Accesibilidad (axe-core) y desborde horizontal, en claro y oscuro, a 1200 y a 320 px.

const assert = require('node:assert/strict');

module.exports = async function accesibilidad({ navegador, abrir, ARGUMENTOS_CONTEXTO, paso, axe }) {
  for (const esquema of ['light', 'dark']) {
    for (const ancho of [1200, 320]) {
      paso(`accesibilidad y desborde: ${esquema}, ${ancho} px`);
      const contexto = await navegador.newContext({ ...ARGUMENTOS_CONTEXTO, colorScheme: esquema, viewport: { width: ancho, height: 900 } });
      const { pagina } = await abrir(contexto);
      await pagina.addScriptTag({ content: axe.source });
      const resultado = await pagina.evaluate(() => axe.run());
      assert.deepEqual(resultado.violations.map((v) => `${v.id}: ${v.nodes.length}`), [], 'violaciones de axe');
      assert.equal(await pagina.evaluate(() => document.documentElement.scrollWidth > window.innerWidth), false, 'la página desborda');
      await contexto.close();
    }
  }
};
