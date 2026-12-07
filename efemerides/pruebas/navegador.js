'use strict';

// La página en Chromium (Playwright): que calcule de verdad, que la casilla del estilo antiguo aparezca y desaparezca
// cuando toca, que los avisos de cúspide y los errores se vean, que no salga nada de la máquina, que no haya errores en la
// consola, que no desborde a 320 px y que axe-core no encuentre violaciones (claro y oscuro).
//
//   node pruebas/navegador.js
//
// Necesita el paquete playwright y axe-core (en la CI se instalan; en las sesiones en la nube,
// NODE_PATH=$(npm root -g) node pruebas/navegador.js) y Chromium. Si la variable CHROMIUM apunta a un ejecutable, se usa ese.

const path = require('node:path');
const assert = require('node:assert/strict');
const { pathToFileURL } = require('node:url');

let playwright;
let axe;
try {
  playwright = require('playwright');
  axe = require('axe-core');
} catch (e) {
  console.error('Faltan playwright o axe-core: npm i --no-save playwright axe-core');
  process.exit(2);
}

const URL_PAGINA = pathToFileURL(path.join(__dirname, '..', 'index.html')).href;

async function principal() {
  const opciones = {};
  if (process.env.CHROMIUM) opciones.executablePath = process.env.CHROMIUM;
  const navegador = await playwright.chromium.launch(opciones);
  const paso = (t) => console.log('· ' + t);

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

  async function llenar(pagina, campos) {
    for (const [id, valor] of Object.entries(campos)) {
      if (id === 'estilo-antiguo') await pagina.setChecked('#estilo-antiguo', valor);
      else if (['mes', 'era', 'calendario', 'sistema'].includes(id)) await pagina.selectOption('#' + id, String(valor));
      else await pagina.fill('#' + id, String(valor));
    }
  }

  const filas = (pagina) => pagina.$$eval('#cuerpos tr', (trs) => trs.map((tr) => [...tr.children].map((c) => c.textContent)));

  const contexto = await navegador.newContext({ viewport: { width: 1100, height: 800 } });
  const { pagina, errores, peticiones } = await abrir(contexto);

  paso('un cálculo corriente: 27 de enero de 1987');
  await llenar(pagina, { dia: 27, mes: 1, anio: 1987, calendario: 'gregoriano' });
  await pagina.click('button[type=submit]');
  assert.equal(await pagina.isVisible('#resultado'), true);
  assert.equal(await pagina.textContent('#titulo'), '27 de enero de 1987 d. C. (gregoriano)');
  const f = await filas(pagina);
  assert.equal(f.length, 9);
  assert.equal(f[0][0], 'Sol');
  assert.equal(f[0][1], '♒ Acuario');
  assert.equal(await pagina.isHidden('#error'), true);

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

  paso('Mercurio el 4 de enero de 1970 sale con sus dos signos');
  await llenar(pagina, { calendario: 'gregoriano', anio: 1970, mes: 1, dia: 4 });
  await pagina.click('button[type=submit]');
  assert.equal((await filas(pagina)).find((x) => x[0] === 'Mercurio')[1], '♑ Capricornio → ♒ Acuario');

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

  paso('los errores se muestran con role=alert y esconden el resultado');
  await llenar(pagina, { anio: 1900, mes: 2, dia: 29, calendario: 'gregoriano' });
  await pagina.click('button[type=submit]');
  assert.equal(await pagina.isVisible('#error'), true);
  assert.match(await pagina.textContent('#error'), /no existe/);
  assert.equal(await pagina.isHidden('#resultado'), true);
  await llenar(pagina, { anio: '' }); // un campo numérico no deja escribir letras
  await pagina.click('button[type=submit]');
  assert.match(await pagina.textContent('#error'), /número entero/);

  paso('nada sale de la máquina y la consola queda limpia');
  assert.deepEqual(peticiones, []);
  assert.deepEqual(errores, []);
  const guardado = await pagina.evaluate(() => ({ local: localStorage.length, sesion: sessionStorage.length, cookies: document.cookie }));
  assert.deepEqual(guardado, { local: 0, sesion: 0, cookies: '' });
  await contexto.close();

  for (const esquema of ['light', 'dark']) {
    for (const ancho of [1200, 320]) {
      paso(`accesibilidad y desborde: ${esquema}, ${ancho} px`);
      const ctx = await navegador.newContext({ colorScheme: esquema, viewport: { width: ancho, height: 900 } });
      const { pagina: pg } = await abrir(ctx);
      await llenar(pg, { calendario: 'juliano', anio: 1731, mes: 2, dia: 1 });
      await pg.check('#estilo-antiguo');
      await pg.click('button[type=submit]');
      await pg.addScriptTag({ content: axe.source });
      const r = await pg.evaluate(() => axe.run());
      assert.deepEqual(r.violations.map((v) => `${v.id}: ${v.nodes.length}`), [], 'violaciones de axe');
      assert.equal(await pg.evaluate(() => document.documentElement.scrollWidth > window.innerWidth), false, 'la página desborda');
      await ctx.close();
    }
  }

  await navegador.close();
  console.log('OK: la página funciona en Chromium.');
}

principal().catch((e) => {
  console.error(e);
  process.exit(1);
});
