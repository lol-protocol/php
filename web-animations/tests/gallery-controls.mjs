// Los controles de la galería (src/animations/index.html): los filtros muestran lo que dicen y dejan marcado solo su
// botón, toda categoría del catálogo tiene el suyo, la búsqueda no exige tildes, los enlaces del modal existen y el
// código que copia 📋 funciona pegado en otra página.
import { ANIMACIONES, Informe, RAIZ, abrirNavegador, urlDe } from './support.mjs';
import { existsSync } from 'node:fs';
import { join } from 'node:path';

const browser = await abrirNavegador();
const page = await browser.newPage();
const informe = new Informe();
informe.vigilar(page);
await page.goto(urlDe(ANIMACIONES, 'index.html'), { waitUntil: 'load' });

const catalogo = await page.evaluate(() => Object.entries(animationsData)
    .flatMap(([grupo, { animations }]) => animations.map(({ id, category }) => ({ id, grupo, categoria: category }))));
const visibles = () => page.$$eval('.card', cartas => cartas.filter(c => c.offsetParent).map(c => c.dataset.animId));
const activos = () => page.$$eval('.filter-btn.active', botones => botones.map(b => b.dataset.filter ?? b.dataset.filterCategory));
const ids = (condicion) => catalogo.filter(condicion).map(a => a.id);

// Cada filtro, justo después de uno del otro tipo: es ahí donde quedaban dos botones marcados.
const grupos = await page.$$eval('[data-filter]', b => b.map(x => x.dataset.filter));
const categorias = await page.$$eval('[data-filter-category]', b => b.map(x => x.dataset.filterCategory));
informe.igual('categorías con botón', [...categorias].sort(), [...new Set(catalogo.map(a => a.categoria))].sort());
for (const grupo of grupos) {
    await page.click(`[data-filter-category="${categorias[0]}"]`);
    await page.click(`[data-filter="${grupo}"]`);
    informe.igual(`grupo ${grupo}`, await visibles(), ids(a => grupo === 'all' || a.grupo === grupo));
    informe.igual(`botón marcado con el grupo ${grupo}`, await activos(), [grupo]);
}
for (const categoria of categorias) {
    await page.click(`[data-filter-category="${categoria}"]`);
    informe.igual(`categoría ${categoria}`, await visibles(), ids(a => a.categoria === categoria));
    informe.igual(`botón marcado con la categoría ${categoria}`, await activos(), [categoria]);
}
await page.click('[data-filter="all"]');
const sinNombre = await page.$$eval('button', botones => botones.filter(b => !b.getAttribute('aria-label') && !/\p{L}|\p{N}/u.test(b.textContent)).length);
informe.igual('botones sin nombre accesible', sinNombre, 0);

for (const texto of ['brújula', 'brujula', 'BRÚJULA']) {
    await page.fill('#searchInput', texto);
    informe.igual(`búsqueda «${texto}»`, await visibles(), ['v']);
}
await page.fill('#searchInput', '');
informe.igual('solo el filtro activo está pulsado', await page.$$eval('[aria-pressed="true"]', b => b.map(x => x.dataset.filter)), ['all']);
informe.igual('cifras de los grupos', await page.$$eval('[data-filter]', b => b.map(x => x.textContent)), ['Todas (36)', 'Iniciales (22)', 'Extendidas (4)', 'Complejas (10)']);
await page.click('.card .card-desc');
await page.waitForURL(/animacion-a\.html$/, { timeout: 3000 }).catch(() => informe.falla('un clic en la tarjeta no abre la animación'));
await page.goBack();

await page.fill('#searchInput', '  brujula ');
informe.igual('búsqueda con espacios alrededor', await visibles(), ['v']);
await page.fill('#searchInput', 'zzzz');
informe.igual('búsqueda sin resultados: aviso visible', await page.isVisible('#noResults'), true);
await page.fill('#searchInput', '');
informe.igual('aviso oculto con resultados', await page.isVisible('#noResults'), false);

for (const { id } of catalogo) {
    await page.click(`[data-anim-id="${id}"] .view-details-btn`);
    const enlaces = await page.$$eval('.modal-overlay .link-btn', a => a.map(x => x.getAttribute('href')));
    informe.igual(`enlaces rotos en el modal de ${id}`, enlaces.filter(href => !existsSync(join(ANIMACIONES, href))), []);
    await page.evaluate(() => document.querySelector('.modal-overlay').remove());
}

// El código copiado, pegado en una página que vive en la raíz del proyecto (de ahí parten sus rutas).
await page.evaluate(() => { galleryModal.writeClipboard = async (texto) => { window.copiado = texto; return true; }; });
const otra = await browser.newPage();
const anfitriona = urlDe(RAIZ, 'pagina-de-prueba.html');
let html = '';
await otra.route(anfitriona, ruta => ruta.fulfill({ contentType: 'text/html', body: html }));
for (const { id } of catalogo) {
    await page.click(`[data-anim-id="${id}"] .copy-code-btn`);
    html = `<!doctype html><meta charset="utf-8"><body>${await page.evaluate(() => window.copiado)}`;
    await otra.goto(anfitriona, { waitUntil: 'load' });
    const marco = otra.frames()[1];
    const funciona = marco ? await marco.evaluate(() => typeof AnimationToggle === 'function' && !!document.querySelector('.control-btn')).catch(() => false) : false;
    if (!funciona) informe.falla(`el código copiado de ${id} no muestra la animación`);
}

// Con «reducir movimiento», las tarjetas de la galería no se deslizan.
await page.emulateMedia({ reducedMotion: 'reduce' });
informe.igual('con «reducir movimiento» las tarjetas no se deslizan',
    await page.$eval('.card', c => parseFloat(getComputedStyle(c).transitionDuration) < 0.001), true);
await browser.close();

informe.terminar('controles de la galería', 'filtros, categorías, búsqueda sin tildes, enlaces y código copiado');
