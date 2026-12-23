// La lluvia de código (animación R) tiene que llover: columnas de caracteres por todo el ancho, moviéndose y sin pisarse.
// La página llegó a mostrar solo el fondo negro: el CSS de los caracteres existía, pero nadie los creaba, y ni el smoke
// test ni el de la pausa lo veían (carga sin errores, y en pausa no se mueve nada).
import { chromium } from 'playwright';
import { dirname, join } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const pagina = pathToFileURL(join(dirname(fileURLToPath(import.meta.url)), '..', 'src', 'animations', 'animacion-r.html')).href;

// CHROMIUM = un Chromium ya instalado (los contenedores de la nube traen otra version que la que baja Playwright).
const browser = await chromium.launch(process.env.CHROMIUM ? { executablePath: process.env.CHROMIUM } : {});
const problemas = [];

for (const width of [390, 1280]) {
    const page = await browser.newPage({ viewport: { width, height: 700 } });
    await page.goto(pagina, { waitUntil: 'load' });
    const columnas = () => page.evaluate(() => [...document.querySelectorAll('.matrix-char')].map(el => {
        const { left, width, top } = el.getBoundingClientRect();
        return { left, ancho: width, top, texto: el.textContent.trim() };
    }));
    const antes = await columnas();
    await page.waitForTimeout(300);
    const despues = await columnas();

    if (antes.length < width / 40) problemas.push(`${width} px: solo ${antes.length} columnas`);
    if (antes.some(c => !c.texto)) problemas.push(`${width} px: hay columnas sin caracteres`);
    if (antes.some((c, i) => c.top === despues[i].top)) problemas.push(`${width} px: hay columnas quietas`);
    if (antes.slice(1).some((c, i) => antes[i].left + antes[i].ancho > c.left + 0.5)) problemas.push(`${width} px: hay columnas que se pisan`);
    if (antes.length && antes.at(-1).left < width * 0.9) problemas.push(`${width} px: no llegan al borde derecho`);
    await page.close();
}
await browser.close();

console.log(problemas.length ? '✗ lluvia de código' : '✓ lluvia de código: las columnas caen por todo el ancho y no se pisan');
problemas.forEach(p => console.log(`    ${p}`));
process.exit(problemas.length ? 1 : 0);
