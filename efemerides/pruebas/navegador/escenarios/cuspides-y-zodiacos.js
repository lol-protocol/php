'use strict';

// Mercurio con dos signos en un día, el aviso de cúspide (con texto, no solo color) y el zodiaco sideral.

const assert = require('node:assert/strict');

/**
 * @param {{ pagina: object, paso: Function, llenar: Function, filas: Function }} c
 */
module.exports = async function cuspidesYZodiacos({ pagina, paso, llenar, filas }) {
  paso('Mercurio el 4 de enero de 1970 sale con sus dos signos');
  await llenar(pagina, { calendario: 'gregoriano', anio: 1970, mes: 1, dia: 4 });
  await pagina.click('button[type=submit]');
  assert.equal((await filas(pagina)).find((x) => x[0].startsWith('Mercurio'))[1], '♑ Capricornio → ♒ Acuario');

  paso('el aviso de cúspide aparece con texto (no solo color) cuando el Sol está sobre el límite de un signo');
  await llenar(pagina, { calendario: 'gregoriano', anio: 2000, mes: 3, dia: 20, hora: '7.55', zona: 0 });
  await pagina.click('button[type=submit]');
  const aviso = await pagina.textContent('#cuerpos tr:first-child .cuspide');
  assert.match(aviso, /^⚠ Muy cerca del límite con (Piscis|Aries)/);
  await llenar(pagina, { hora: '' });

  paso('el zodiaco sideral funciona con fecha (el 1 de abril de 2024 el Sol está en Piscis)');
  await llenar(pagina, { anio: 2024, mes: 4, dia: 1, sistema: 'sideral' });
  await pagina.click('button[type=submit]');
  assert.equal((await filas(pagina))[0][1], '♓ Piscis');
  await llenar(pagina, { sistema: 'tropical' });
};
