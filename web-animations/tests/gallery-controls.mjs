// Los controles de la galería (src/animations/index.html): los filtros muestran lo que dicen y dejan marcado solo su
// botón, toda categoría del catálogo tiene el suyo, la búsqueda no exige tildes, los enlaces del modal existen y el
// código que copia 📋 funciona pegado en otra página.
import { chromium } from 'playwright';
import { existsSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const raiz = join(dirname(fileURLToPath(import.meta.url)), '..');
const carpeta = join(raiz, 'src', 'animations');

// CHROMIUM = un Chromium ya instalado (los contenedores de la nube traen otra version que la que baja Playwright).
const browser = await chromium.launch(process.env.CHROMIUM ? { executablePath: process.env.CHROMIUM } : {});
const page = await browser.newPage();
const problemas = [];
const igual = (cosa, obtenido, esperado) => {
    if (JSON.stringify(obtenido) !== JSON.stringify(esperado)) problemas.push(`${cosa}: ${JSON.stringify(obtenido)} en vez de ${JSON.stringify(esperado)}`);
};
page.on('pageerror', err => problemas.push(`JS: ${err.message}`));
await page.goto(pathToFileURL(join(carpeta, 'index.html')).href, { waitUntil: 'load' });

const catalogo = await page.evaluate(() => Object.entries(animationsData)
    .flatMap(([grupo, { animations }]) => animations.map(({ id, category }) => ({ id, grupo, categoria: category }))));
const visibles = () => page.$$eval('.card', cartas => cartas.filter(c => c.offsetParent).map(c => c.dataset.animId));
const activos = () => page.$$eval('.filter-btn.active', botones => botones.map(b => b.dataset.filter ?? b.dataset.filterCategory));
const ids = (condicion) => catalogo.filter(condicion).map(a => a.id);

// Cada filtro, justo después de uno del otro tipo: es ahí donde quedaban dos botones marcados.
const grupos = await page.$$eval('[data-filter]', b => b.map(x => x.dataset.filter));
const categorias = await page.$$eval('[data-filter-category]', b => b.map(x => x.dataset.filterCategory));
igual('categorías con botón', [...categorias].sort(), [...new Set(catalogo.map(a => a.categoria))].sort());
for (const grupo of grupos) {
    await page.click(`[data-filter-category="${categorias[0]}"]`);
    await page.click(`[data-filter="${grupo}"]`);
    igual(`grupo ${grupo}`, await visibles(), ids(a => grupo === 'all' || a.grupo === grupo));
    igual(`botón marcado con el grupo ${grupo}`, await activos(), [grupo]);
}
for (const categoria of categorias) {
    await page.click(`[data-filter-category="${categoria}"]`);
    igual(`categoría ${categoria}`, await visibles(), ids(a => a.categoria === categoria));
    igual(`botón marcado con la categoría ${categoria}`, await activos(), [categoria]);
}
await page.click('[data-filter="all"]');

for (const texto of ['brújula', 'brujula', 'BRÚJULA']) {
    await page.fill('#searchInput', texto);
    igual(`búsqueda «${texto}»`, await visibles(), ['v']);
}
await page.fill('#searchInput', '');

for (const { id } of catalogo) {
    await page.click(`[data-anim-id="${id}"] .view-details-btn`);
    const enlaces = await page.$$eval('.modal-overlay .link-btn', a => a.map(x => x.getAttribute('href')));
    igual(`enlaces rotos en el modal de ${id}`, enlaces.filter(href => !existsSync(join(carpeta, href))), []);
    await page.evaluate(() => document.querySelector('.modal-overlay').remove());
}

// El código copiado, pegado en una página que vive en la raíz del proyecto (de ahí parten sus rutas).
await page.evaluate(() => { dashboard.writeClipboard = async (texto) => { window.copiado = texto; return true; }; });
const otra = await browser.newPage();
const anfitriona = pathToFileURL(join(raiz, 'pagina-de-prueba.html')).href;
let html = '';
await otra.route(anfitriona, ruta => ruta.fulfill({ contentType: 'text/html', body: html }));
for (const { id } of catalogo) {
    await page.click(`[data-anim-id="${id}"] .copy-code-btn`);
    html = `<!doctype html><meta charset="utf-8"><body>${await page.evaluate(() => window.copiado)}`;
    await otra.goto(anfitriona, { waitUntil: 'load' });
    const marco = otra.frames()[1];
    const funciona = marco ? await marco.evaluate(() => typeof AnimationToggle === 'function' && !!document.querySelector('.control-btn')).catch(() => false) : false;
    if (!funciona) problemas.push(`el código copiado de ${id} no muestra la animación`);
}
await browser.close();

console.log(problemas.length ? '✗ controles de la galería' : '✓ controles de la galería: filtros, categorías, búsqueda sin tildes, enlaces y código copiado');
problemas.forEach(p => console.log(`    ${p}`));
process.exit(problemas.length ? 1 : 0);
