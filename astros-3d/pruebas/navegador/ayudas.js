'use strict';

// Lo que comparten los escenarios del visor en Chromium: abrir la página vigilando errores y peticiones, esperar un
// cuadro dibujado y medir si el lienzo tiene un astro (sin comparar píxeles exactos, que cambian con la GPU).

const path = require('node:path');
const crypto = require('node:crypto');
const { pathToFileURL } = require('node:url');

const URL_PAGINA = pathToFileURL(path.join(__dirname, '..', '..', 'index.html')).href;
// WebGL por software: el runner de la CI no tiene GPU.
const ARGUMENTOS_CHROMIUM = ['--use-angle=swiftshader', '--enable-unsafe-swiftshader', '--ignore-gpu-blocklist'];

const paso = (texto) => console.log('· ' + texto);

/** Abre la página (con un fragmento, si se da: '#marte') y anota los errores de consola y toda petición que no sea a un archivo local ni a un data:. */
async function abrir(contexto, fragmento = '') {
  const pagina = await contexto.newPage();
  const errores = [];
  const peticiones = [];
  pagina.on('pageerror', (e) => errores.push(e.message));
  pagina.on('console', (m) => { if (m.type() === 'error') errores.push(m.text()); });
  pagina.on('request', (r) => { if (!r.url().startsWith('file:') && !r.url().startsWith('data:')) peticiones.push(r.url()); });
  await pagina.goto(URL_PAGINA + fragmento);
  await esperarCuadro(pagina);
  return { pagina, errores, peticiones };
}

/** Espera a que el navegador pinte dos cuadros: lo que se dibujó ya está en pantalla. */
const esperarCuadro = (pagina) => pagina.evaluate(() => new Promise((ok) => requestAnimationFrame(() => requestAnimationFrame(ok))));

/** La imagen del lienzo (PNG) y su huella, para saber si cambió entre dos momentos. */
async function capturar(pagina) {
  await esperarCuadro(pagina);
  const png = await pagina.locator('#escena').screenshot();
  return { png, huella: crypto.createHash('sha1').update(png).digest('hex') };
}

/**
 * Mide la imagen del lienzo: cuántos colores distintos tiene y qué fracción de los píxeles no es el fondo del visor.
 * Un lienzo vacío o de un solo color sale con fracción 0.
 */
function medir(pagina, png) {
  return pagina.evaluate(async (base64) => {
    const imagen = new Image();
    imagen.src = 'data:image/png;base64,' + base64;
    await imagen.decode();
    const c = document.createElement('canvas');
    c.width = imagen.width;
    c.height = imagen.height;
    const g = c.getContext('2d');
    g.drawImage(imagen, 0, 0);
    const d = g.getImageData(0, 0, c.width, c.height).data;
    const colores = new Set();
    let astro = 0;
    for (let i = 0; i < d.length; i += 4) {
      colores.add((d[i] << 16) | (d[i + 1] << 8) | d[i + 2]);
      if (Math.abs(d[i] - 5) > 6 || Math.abs(d[i + 1] - 6) > 6 || Math.abs(d[i + 2] - 10) > 6) astro++;
    }
    return { colores: colores.size, fraccion: astro / (d.length / 4) };
  }, png.toString('base64'));
}

module.exports = { ARGUMENTOS_CHROMIUM, abrir, esperarCuadro, capturar, medir, paso };
