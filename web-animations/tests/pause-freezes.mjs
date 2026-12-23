// «Pausar» congela la página entera, en las 36 animaciones: tras el clic no queda ninguna animación CSS corriendo
// (tampoco en ::before/::after ni en los elementos creados por JavaScript) y nada aparece, se mueve ni se borra
// aunque pasen seis segundos. «Reanudar» la vuelve a poner en marcha.
// El smoke test solo mira que cambie el texto del botón, y con eso siete animaciones seguían moviéndose en pausa.
import { chromium } from 'playwright';
import { readdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const carpeta = join(dirname(fileURLToPath(import.meta.url)), '..', 'src', 'animations');
const pendientes = readdirSync(carpeta).filter(f => /^animacion-.*\.html$/.test(f)).sort();
const total = pendientes.length;
const EN_PARALELO = 6;

// CHROMIUM = un Chromium ya instalado (los contenedores de la nube traen otra version que la que baja Playwright).
const browser = await chromium.launch(process.env.CHROMIUM ? { executablePath: process.env.CHROMIUM } : {});
const problemas = [];

// Las transiciones del propio botón no cuentan: solo las animaciones con @keyframes.
const corriendo = page => page.evaluate(() => document.getAnimations()
    .filter(a => a instanceof CSSAnimation && a.playState === 'running')
    .map(a => a.animationName));
// Todo menos el botón: así se ven también los cambios que hace JavaScript (posiciones, elementos nuevos o borrados).
const escena = page => page.evaluate(() => [...document.body.children].filter(e => e.tagName !== 'BUTTON').map(e => e.outerHTML).join(''));

async function revisar(archivo) {
    const page = await browser.newPage();
    await page.clock.install();              // para adelantar los temporizadores sin esperarlos
    await page.goto(pathToFileURL(join(carpeta, archivo)).href, { waitUntil: 'load' });
    await page.waitForTimeout(800);          // que los emisores (W, AH, AJ) ya tengan algo en pantalla

    await page.click('.control-btn');
    const siguen = await corriendo(page);
    if (siguen.length) problemas.push(`${archivo}: en pausa sigue corriendo ${[...new Set(siguen)].join(', ')} (${siguen.length})`);

    const alPausar = await escena(page);
    await page.clock.runFor(6000);
    if (await escena(page) !== alPausar) problemas.push(`${archivo}: en pausa la escena cambia`);

    await page.click('.control-btn');
    await page.waitForTimeout(300);
    if (!(await corriendo(page)).length && await escena(page) === alPausar) problemas.push(`${archivo}: no se reanuda`);
    await page.close();
}

await Promise.all(Array.from({ length: EN_PARALELO }, async () => {
    while (pendientes.length) await revisar(pendientes.shift());
}));
await browser.close();

console.log(problemas.length ? '✗ pausa' : `✓ pausa: las ${total} animaciones se congelan enteras y se reanudan`);
problemas.sort().forEach(p => console.log(`    ${p}`));
process.exit(problemas.length ? 1 : 0);
