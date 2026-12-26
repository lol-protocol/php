// Abre cada página en Chromium y falla si hay errores de JS, recursos que
// no cargan, helpers compartidos sin aplicar, o un botón de pausa que no responde.
import { ANIMACIONES, Informe, abrirNavegador, enParalelo, paginasDeAnimacion, urlDe } from './support.mjs';

const paginas = [...paginasDeAnimacion(), 'index.html'];
const browser = await abrirNavegador();
const informe = new Informe();

await enParalelo(paginas, async (archivo) => {
    const page = await browser.newPage();
    const propio = new Informe();
    propio.vigilar(page);
    page.on('requestfailed', req => propio.falla(`no carga: ${req.url().split('/web-animations/')[1] ?? req.url()}`));
    await page.goto(urlDe(ANIMACIONES, archivo), { waitUntil: 'load' });

    if (archivo !== 'index.html') {
        const cargado = await page.evaluate(() => ({
            css: getComputedStyle(document.documentElement).getPropertyValue('--primary-gradient').trim() !== '',
            js: typeof AnimationToggle === 'function',
        }));
        propio.igual('common.css y common.js aplicados', cargado, { css: true, js: true });

        // Para un lector de pantalla: un contenido principal con todo dentro y un solo título de primer nivel.
        const estructura = await page.evaluate(() => [document.querySelectorAll('main').length, document.querySelectorAll('h1').length,
            [...document.body.children].filter(e => !e.matches('main, script')).length]);
        propio.igual('main, h1 y contenido fuera de main', estructura, [1, 1, 0]);

        const boton = page.locator('.control-btn');
        const antes = await boton.textContent();
        await boton.click();
        if (await boton.textContent() === antes) propio.falla(`el botón no cambió de estado ("${antes}")`);
    }

    await page.waitForTimeout(300);
    await page.close();
    propio.problemas.forEach(p => informe.falla(`${archivo}: ${p}`));
});
await browser.close();

informe.terminar('smoke', `${paginas.length} páginas sin errores`);
