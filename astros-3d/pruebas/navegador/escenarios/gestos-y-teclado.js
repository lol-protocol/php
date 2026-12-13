'use strict';

// Los gestos (arrastre, rueda), el teclado, «Restablecer vista» y el giro: cada uno cambia la imagen, y volver a
// la vista inicial la deja igual que antes.

const assert = require('node:assert/strict');

module.exports = async function gestosYTeclado({ pagina, capturar, paso }) {
  await pagina.click('#lista-astros button[data-id="tierra"]');
  const inicial = (await capturar(pagina)).huella;
  const caja = await pagina.locator('#escena').boundingBox();
  const cx = caja.x + caja.width / 2;
  const cy = caja.y + caja.height / 2;

  paso('arrastre y rueda cambian la vista; «Restablecer vista» la devuelve');
  await pagina.mouse.move(cx, cy);
  await pagina.mouse.down();
  await pagina.mouse.move(cx + 80, cy + 40, { steps: 5 });
  await pagina.mouse.up();
  const girada = (await capturar(pagina)).huella;
  assert.notEqual(girada, inicial, 'arrastrar no cambió la imagen');
  await pagina.mouse.wheel(0, -300);
  assert.notEqual((await capturar(pagina)).huella, girada, 'la rueda no cambió la imagen');
  await pagina.click('#reiniciar');
  assert.equal((await capturar(pagina)).huella, inicial, '«Restablecer vista» no volvió a la vista inicial');

  paso('teclado: flechas giran, + acerca e Inicio restablece');
  await pagina.focus('#escena');
  // Con el teclado en uso el lienzo muestra su contorno de foco: la imagen base se toma ya con él (Inicio no cambia la vista).
  await pagina.keyboard.press('Home');
  const enfocada = (await capturar(pagina)).huella;
  await pagina.keyboard.press('ArrowLeft');
  assert.notEqual((await capturar(pagina)).huella, enfocada, 'la flecha no giró la vista');
  await pagina.keyboard.press('+');
  await pagina.keyboard.press('Home');
  assert.equal((await capturar(pagina)).huella, enfocada, 'Inicio no restableció la vista');

  paso('giro: «Girar» mueve el astro, el deslizador cambia el texto y «Pausar giro» lo detiene');
  assert.equal(await pagina.getAttribute('#girar', 'aria-pressed'), 'false', 'el astro debe empezar quieto');
  const textoAntes = await pagina.textContent('#velocidad-texto');
  await pagina.fill('#velocidad', '0.5');
  assert.notEqual(await pagina.textContent('#velocidad-texto'), textoAntes, 'el texto de la velocidad no cambió');
  await pagina.click('#girar');
  assert.equal(await pagina.getAttribute('#girar', 'aria-pressed'), 'true');
  await pagina.waitForFunction(() => document.getElementById('girar').textContent === 'Pausar giro');
  await pagina.waitForTimeout(400);
  assert.notEqual((await capturar(pagina)).huella, enfocada, 'con el giro activo la imagen no cambió');
  await pagina.click('#girar');
  assert.equal(await pagina.getAttribute('#girar', 'aria-pressed'), 'false');
};
