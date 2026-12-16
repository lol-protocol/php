'use strict';

// La casilla del estilo antiguo: cuándo aparece, la doble fecha, el año calculado y la casilla marcada que ya no corresponde.

const assert = require('node:assert/strict');

/**
 * @param {{ pagina: object, paso: Function, llenar: Function, filas: Function }} c
 */
module.exports = async function estiloAntiguo({ pagina, paso, llenar, filas }) {
  paso('la casilla del estilo antiguo está oculta, y aparece solo con el calendario juliano de enero a marzo');
  assert.equal(await pagina.isVisible('#estilo-antiguo-etiqueta'), false);
  await llenar(pagina, { calendario: 'juliano', anio: 1731, mes: 2, dia: 1 });
  assert.equal(await pagina.isVisible('#estilo-antiguo-etiqueta'), true);
  assert.equal(await pagina.isEnabled('#estilo-antiguo'), true);
  await llenar(pagina, { mes: 7 });
  assert.equal(await pagina.isVisible('#estilo-antiguo-etiqueta'), false);
  await llenar(pagina, { mes: 2 });
  assert.equal(await pagina.isVisible('#estilo-antiguo-etiqueta'), true);

  paso('un febrero juliano de 1900 (Rusia, Grecia) no ofrece la casilla ni advierte de doble fecha');
  await llenar(pagina, { anio: 1900 });
  assert.equal(await pagina.isVisible('#estilo-antiguo-etiqueta'), false);
  await pagina.click('button[type=submit]');
  assert.doesNotMatch(await pagina.textContent('#equivalente'), /doble fecha/);
  await llenar(pagina, { anio: 1731 });

  paso('sin marcar la casilla, el resultado advierte de la doble fecha; marcada, dice con qué año calculó');
  await pagina.click('button[type=submit]');
  assert.match(await pagina.textContent('#equivalente'), /doble fecha \(1731\/32\)/);
  const jdSin = await filas(pagina);
  await pagina.check('#estilo-antiguo');
  await pagina.click('button[type=submit]');
  assert.match(await pagina.textContent('#titulo'), /\(juliano, estilo antiguo\)$/);
  assert.match(await pagina.textContent('#equivalente'), /se calculó para el 1 de febrero de 1732 d\. C\./);
  assert.notDeepEqual(await filas(pagina), jdSin, 'el año distinto tiene que mover las longitudes');

  paso('una casilla marcada que ya no corresponde se ignora sin error (cambiar de mes la oculta pero queda marcada)');
  await llenar(pagina, { mes: 7 });
  await pagina.click('button[type=submit]');
  assert.equal(await pagina.isHidden('#error'), true);
  assert.doesNotMatch(await pagina.textContent('#titulo'), /estilo antiguo/);
};
