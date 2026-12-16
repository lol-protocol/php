'use strict';

// Lo que comparten los escenarios de la página en Chromium: abrirla vigilando errores y peticiones, llenar campos y leer la tabla.

const path = require('node:path');
const { pathToFileURL } = require('node:url');

const URL_PAGINA = pathToFileURL(path.join(__dirname, '..', '..', 'index.html')).href;
const CAMPOS_DE_LISTA = ['mes', 'era', 'calendario', 'sistema'];

const paso = (texto) => console.log('· ' + texto);

/** Abre la página y anota los errores de consola y toda petición que no sea a un archivo local ni a un data:. */
async function abrir(contexto) {
  const pagina = await contexto.newPage();
  const errores = [];
  const peticiones = [];
  pagina.on('pageerror', (e) => errores.push(e.message));
  pagina.on('console', (m) => { if (m.type() === 'error') errores.push(m.text()); });
  pagina.on('request', (r) => { if (!r.url().startsWith('file:') && !r.url().startsWith('data:')) peticiones.push(r.url()); });
  await pagina.goto(URL_PAGINA);
  return { pagina, errores, peticiones };
}

/** Llena los campos del formulario por su id: la casilla, las listas y los campos de texto o número. */
async function llenar(pagina, campos) {
  for (const [id, valor] of Object.entries(campos)) {
    if (id === 'estilo-antiguo') await pagina.setChecked('#estilo-antiguo', valor);
    else if (CAMPOS_DE_LISTA.includes(id)) await pagina.selectOption('#' + id, String(valor));
    else await pagina.fill('#' + id, String(valor));
  }
}

/** Las filas de la tabla de resultados, cada una como la lista del texto de sus celdas. */
const filas = (pagina) => pagina.$$eval('#cuerpos tr', (trs) => trs.map((tr) => [...tr.children].map((c) => c.textContent)));

module.exports = { abrir, llenar, filas, paso };
