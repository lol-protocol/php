'use strict';

// La carga y el recorrido de los 52 astros: sin errores, sin avisos, sin pedir nada a la red, y cada astro pinta algo
// distinto en el lienzo con su ficha al lado.

const assert = require('node:assert/strict');

module.exports = async function cargaYRecorrido({ pagina, errores, peticiones, capturar, medir, paso }) {
  paso('carga: WebGL2 disponible, lista completa y la Tierra elegida');
  assert.equal(await pagina.locator('#aviso').isHidden(), true, 'el aviso de WebGL no debería verse');
  const total = await pagina.evaluate(() => window.ASTROS_DATOS.astros.length);
  assert.equal(await pagina.locator('#lista-astros button[data-id]').count(), total, 'un botón por astro');
  assert.equal(await pagina.textContent('#ficha h2'), 'Tierra');
  assert.equal(await pagina.getAttribute('#lista-astros button[data-id="tierra"]', 'aria-pressed'), 'true');

  paso('un astro nuevo: la ficha se pinta antes de generar sus texturas; uno ya visto no espera');
  const elegir = (id) => pagina.evaluate((astro) => new Promise((ok) => {
    const lienzo = document.getElementById('escena');
    document.querySelector(`#lista-astros button[data-id="${astro}"]`).click();
    const ficha = document.querySelector('#ficha h2').textContent;
    const ocupado = () => lienzo.getAttribute('aria-busy');
    // En el primer cuadro después del clic todavía no se ha generado nada; en el segundo, ya.
    requestAnimationFrame(() => {
      const primero = ocupado();
      requestAnimationFrame(() => ok({ ficha, primero, segundo: ocupado() }));
    });
  }), id);
  assert.deepEqual(await elegir('luna'), { ficha: 'Luna', primero: 'true', segundo: null });
  assert.deepEqual(await elegir('tierra'), { ficha: 'Tierra', primero: null, segundo: null });

  paso('recorrido: cada astro se dibuja, con su ficha y su botón marcado');
  const huellas = new Set();
  for (const id of await pagina.$$eval('#lista-astros button[data-id]', (bs) => bs.map((b) => b.dataset.id))) {
    const boton = pagina.locator(`#lista-astros button[data-id="${id}"]`);
    const nombre = (await boton.textContent()).trim();
    await boton.click();
    assert.equal(await boton.getAttribute('aria-pressed'), 'true', id);
    assert.equal(await pagina.textContent('#ficha h2'), nombre, id);
    assert.match(await pagina.getAttribute('#escena', 'aria-label'), new RegExp(nombre), id);
    const { png, huella } = await capturar(pagina);
    const { colores, fraccion } = await medir(pagina, png);
    assert.ok(colores > 30 && fraccion > 0.03 && fraccion < 0.95, `${id}: lienzo sin astro (${colores} colores, ${fraccion.toFixed(3)})`);
    huellas.add(huella);
  }
  assert.equal(huellas.size, total, 'cada astro debe verse distinto de los demás');

  assert.deepEqual(errores, [], 'errores de consola');
  assert.deepEqual(peticiones, [], 'el visor no debería pedir nada a la red');
};
