// La lluvia de código (animación R) tiene que llover: columnas de caracteres por todo el ancho, moviéndose y sin pisarse.
// La página llegó a mostrar solo el fondo negro: el CSS de los caracteres existía, pero nadie los creaba, y ni el smoke
// test ni el de la pausa lo veían (carga sin errores, y en pausa no se mueve nada).
import { ANIMACIONES, Informe, abrirNavegador, urlDe } from './support.mjs';

const informe = new Informe();
const browser = await abrirNavegador();

// Cada caso abre la página con un ancho y la lleva a otro (o lo deja igual): como al girar un teléfono.
for (const [alAbrir, width] of [[390, 390], [1280, 1280], [844, 390], [390, 844]]) {
    const page = await browser.newPage({ viewport: { width: alAbrir, height: 700 } });
    await page.goto(urlDe(ANIMACIONES, 'animacion-r.html'), { waitUntil: 'load' });
    await page.setViewportSize({ width, height: 700 });
    await page.waitForTimeout(100);
    const columnas = () => page.evaluate(() => [...document.querySelectorAll('.matrix-char')].map(el => {
        const { left, width, top } = el.getBoundingClientRect();
        return { left, ancho: width, top, texto: el.textContent.trim() };
    }));
    const antes = await columnas();
    await page.waitForTimeout(300);
    const despues = await columnas();

    if (antes.length < width / 40) informe.falla(`${width} px: solo ${antes.length} columnas`);
    if (antes.some(c => !c.texto)) informe.falla(`${width} px: hay columnas sin caracteres`);
    if (antes.some((c, i) => c.top === despues[i].top)) informe.falla(`${width} px: hay columnas quietas`);
    if (antes.slice(1).some((c, i) => antes[i].left + antes[i].ancho > c.left + 0.5)) informe.falla(`${width} px: hay columnas que se pisan`);
    if (antes.length && antes.at(-1).left < width * 0.9) informe.falla(`${width} px: no llegan al borde derecho`);
    await page.close();
}
await browser.close();

informe.terminar('lluvia de código', 'las columnas caen por todo el ancho y no se pisan');
