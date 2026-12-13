'use strict';

// Accesibilidad (axe-core) y desborde horizontal, en claro y oscuro, a 1200 y a 320 px. El desborde se mide con varios
// astros (las fichas más largas) y también con una tipografía ancha: así no depende de las fuentes del equipo (la del runner
// de la CI es más ancha que la de una sesión en la nube, y ahí apareció el desborde de la ficha a 320 px).

const assert = require('node:assert/strict');

const ASTROS_A_MEDIR = ['tierra', 'saturno', 'luna', 'sirio'];

/** Los elementos que se pasan del borde derecho de la ventana, para que el mensaje del fallo diga cuáles son. */
const desbordados = (pagina) => pagina.evaluate(() => {
  const ancho = window.innerWidth;
  const fuera = [...document.querySelectorAll('body *')].filter((e) => e.getBoundingClientRect().right > ancho + 0.5);
  return fuera.slice(0, 5).map((e) => e.tagName.toLowerCase() + (e.id ? '#' + e.id : '') + ' (' + Math.round(e.getBoundingClientRect().right) + ' px)');
});

async function medirDesborde(pagina, etiqueta) {
  for (const id of ASTROS_A_MEDIR) {
    await pagina.click(`#lista-astros button[data-id="${id}"]`);
    assert.deepEqual(await desbordados(pagina), [], `la página desborda (${etiqueta}, ${id})`);
    assert.equal(await pagina.evaluate(() => document.documentElement.scrollWidth > window.innerWidth), false, `scroll horizontal (${etiqueta}, ${id})`);
  }
}

module.exports = async function accesibilidad({ navegador, abrir, ARGUMENTOS_CONTEXTO, paso, axe }) {
  for (const esquema of ['light', 'dark']) {
    for (const ancho of [1200, 320]) {
      paso(`accesibilidad y desborde: ${esquema}, ${ancho} px`);
      const contexto = await navegador.newContext({ ...ARGUMENTOS_CONTEXTO, colorScheme: esquema, viewport: { width: ancho, height: 900 } });
      const { pagina } = await abrir(contexto);
      await pagina.addScriptTag({ content: axe.source });
      const resultado = await pagina.evaluate(() => axe.run());
      assert.deepEqual(resultado.violations.map((v) => `${v.id}: ${v.nodes.length}`), [], 'violaciones de axe');
      await medirDesborde(pagina, 'tipografía del equipo');
      await pagina.addStyleTag({ content: '* { font-family: monospace !important; }' });
      await medirDesborde(pagina, 'tipografía ancha');
      await contexto.close();
    }
  }
};
