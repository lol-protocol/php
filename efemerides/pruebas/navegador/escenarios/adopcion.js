'use strict';

// La tabla de la adopción del gregoriano: está plegada, se abre y trae una fila por lugar de los datos.

const assert = require('node:assert/strict');
const datos = require('../../../datos/estatico/adopcion-gregoriano.json');

module.exports = async function adopcion({ pagina, paso }) {
  paso('adopción del gregoriano: plegada; al abrirla, una fila por lugar');
  assert.equal(await pagina.locator('#adopcion-filas tr:visible').count(), 0);
  await pagina.click('#adopcion summary');
  assert.equal(await pagina.locator('#adopcion-filas tr:visible').count(), datos.lugares.length);
  assert.match(await pagina.textContent('#adopcion-filas tr:first-child'), /15 de octubre de 1582/);
};
