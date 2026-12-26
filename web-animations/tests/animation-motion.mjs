// Las 36 animaciones se ven y se pueden parar:
//  - algo visible se mueve. Una página puede cargar sin errores y no dibujar nada: el polígono de F usaba un degradado
//    que no existía y en R nadie creaba los caracteres;
//  - «Pausar» congela la página entera: no queda ninguna animación CSS corriendo (tampoco en ::before/::after ni en los
//    elementos creados por JavaScript) y nada aparece, se mueve ni se borra aunque pasen seis segundos;
//  - «Reanudar» la vuelve a poner en marcha.
import { ANIMACIONES, Informe, abrirNavegador, enParalelo, paginasDeAnimacion, urlDe } from './support.mjs';

const paginas = paginasDeAnimacion();
const browser = await abrirNavegador();
const informe = new Informe();

// Lo que se ve, sin el panel ni el botón.
const foto = async (page) => (await page.screenshot({ style: '.info-panel, .control-btn { visibility: hidden !important; }' })).toString('base64');
const corriendo = (page) => page.evaluate(() => document.getAnimations()
    .filter(a => a instanceof CSSAnimation && a.playState === 'running')
    .map(a => a.animationName));
// Todo menos el botón: así se ven también los cambios que hace JavaScript (posiciones, elementos nuevos o borrados).
const escena = (page) => page.evaluate(() => [...document.querySelector('.animation-main').children].filter(e => e.tagName !== 'BUTTON').map(e => e.outerHTML).join(''));

await enParalelo(paginas, async (archivo) => {
    const page = await browser.newPage({ viewport: { width: 900, height: 720 } });
    await page.clock.install();              // para adelantar los temporizadores sin esperarlos
    await page.goto(urlDe(ANIMACIONES, archivo), { waitUntil: 'load' });

    // Varias fotos a destiempo: un péndulo puede pasar por el mismo sitio en dos de ellas.
    const primera = await foto(page);
    let seMueve = false;
    for (const espera of [300, 170, 330]) {
        await page.waitForTimeout(espera);
        seMueve ||= await foto(page) !== primera;
    }
    if (!seMueve) informe.falla(`${archivo}: no se ve nada en movimiento`);

    await page.click('.control-btn');
    const siguen = await corriendo(page);
    if (siguen.length) informe.falla(`${archivo}: en pausa sigue corriendo ${[...new Set(siguen)].join(', ')} (${siguen.length})`);

    await page.waitForTimeout(100);          // que lleguen los animationend que ya estaban en camino
    const alPausar = await escena(page);
    await page.clock.runFor(6000);
    if (await escena(page) !== alPausar) informe.falla(`${archivo}: en pausa la escena cambia`);

    await page.click('.control-btn');
    // Las secuencias siguen donde quedaron y, con la máquina cargada, tardan: se mira varias veces antes de fallar.
    let reanuda = false;
    for (let intento = 0; intento < 10 && !reanuda; intento++) {
        await page.clock.runFor(500);
        await page.waitForTimeout(100);
        reanuda = (await corriendo(page)).length > 0 || await escena(page) !== alPausar;
    }
    if (!reanuda) informe.falla(`${archivo}: no se reanuda`);
    await page.close();
});
await browser.close();

informe.terminar('movimiento y pausa', `las ${paginas.length} animaciones se ven, se congelan enteras y se reanudan`);
