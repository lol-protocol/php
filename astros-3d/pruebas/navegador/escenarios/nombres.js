'use strict';

// El idioma de los nombres: cambia la lista y la ficha, marca el idioma para los lectores de pantalla y se recuerda.

const assert = require('node:assert/strict');

module.exports = async function nombres({ contexto, abrir, paso }) {
  paso('nombres: 30 idiomas; al cambiar, la lista y la ficha lo siguen, y se recuerda al volver a abrir');
  const { pagina, errores } = await abrir(contexto, '#marte');
  assert.equal(await pagina.locator('#idioma option').count(), 30);
  assert.equal(await pagina.inputValue('#idioma'), 'es');
  await pagina.selectOption('#idioma', 'ar');
  const titulo = pagina.locator('#ficha h2');
  assert.equal(await titulo.textContent(), 'المريخ');
  assert.equal(await titulo.getAttribute('lang'), 'ar');
  assert.match(await pagina.textContent('#ficha .categoria'), /en español, Marte/);
  assert.equal(await pagina.textContent('#lista-astros button[data-id="saturno"]'), 'زحل');
  await pagina.selectOption('#idioma', 'bn');
  assert.equal(await pagina.locator('#lista-astros button[data-id="mimas"] [lang]').getAttribute('lang'), 'en', 'lo que falta sale en inglés');
  await pagina.close();

  const otra = await abrir(contexto);
  assert.equal(await otra.pagina.inputValue('#idioma'), 'bn');
  await otra.pagina.selectOption('#idioma', 'es');
  assert.equal(await otra.pagina.textContent('#ficha h2'), 'Tierra');
  assert.deepEqual([...errores, ...otra.errores], [], 'errores de consola');
  await otra.pagina.close();
};
