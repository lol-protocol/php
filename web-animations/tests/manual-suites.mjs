// Las suites manuales de tests/index.html se ejecutan enteras desde sus botones: la de rendimiento llegó a no terminar
// nunca y la de accesibilidad a dar por buenas cosas que no miraba, y nadie lo vio porque solo se abren a mano.
import { createServer } from 'node:http';
import { readFile } from 'node:fs/promises';
import { extname, join, normalize } from 'node:path';
import { Informe, RAIZ, abrirNavegador } from './support.mjs';

const TIPOS = { '.html': 'text/html', '.js': 'text/javascript', '.css': 'text/css' };
const servidor = createServer(async (peticion, respuesta) => {
    try {
        const ruta = normalize(new URL(peticion.url, 'http://localhost').pathname);
        const cuerpo = await readFile(join(RAIZ, ruta));
        respuesta.writeHead(200, { 'Content-Type': `${TIPOS[extname(ruta)] ?? 'text/plain'}; charset=utf-8` }).end(cuerpo);
    } catch {
        respuesta.writeHead(404).end();
    }
});
await new Promise(resolve => servidor.listen(0, '127.0.0.1', resolve));

const informe = new Informe();
const browser = await abrirNavegador();
const page = await browser.newPage();
informe.vigilar(page);
await page.goto(`http://127.0.0.1:${servidor.address().port}/tests/index.html`);

const comprobaciones = [];
for (const suite of ['AnimationTestSuite', 'AccessibilityTestSuite', 'PerformanceTestSuite']) {
    // Los FPS dependen del equipo: en CI solo interesa que la suite termine y mida algo, con una muestra corta.
    if (suite === 'PerformanceTestSuite') await page.evaluate(() => { PerformanceTestSuite.SAMPLE = ['a', 'g']; });
    await page.click(`[data-suite="${suite}"]`);
    await page.waitForSelector('#exportJsonBtn:not([disabled])', { timeout: 30_000 })
        .catch(() => informe.falla(`${suite}: no termina`));
    const { tests, html, summary } = await page.evaluate(() => ({ ...currentSuite?.results, html: currentSuite?.exportHTML() }));
    if (!tests?.length) { informe.falla(`${suite}: no comprobó nada`); continue; }
    comprobaciones.push(...tests);
    informe.igual(`${suite}: comprobaciones en el informe exportado`, html.match(/class="test-result /g)?.length, tests.length);
    if (suite === 'PerformanceTestSuite') {
        if (!(summary.avgFps > 0)) informe.falla(`${suite}: no midió los FPS (${summary.avgFps})`);
        continue;
    }
    // Los avisos (WARN) no rompen la CI: son lo ya anotado en 02-PENDIENTES.md.
    for (const t of tests.filter(t => t.status === 'FAIL')) informe.falla(`${suite}: ${t.test}: ${t.message}`);
}
await browser.close();
servidor.close();

informe.terminar('suites manuales', `${comprobaciones.length} comprobaciones ejecutadas desde sus botones`);
