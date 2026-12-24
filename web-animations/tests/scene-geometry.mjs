// El dibujo de las animaciones es el que dice su nombre: la bola no atraviesa las paredes (J), los engranajes encajan
// (T y AB), hay espiral (N), ramas (X), panal (Y), reflejos (AD), red (AE), telaraña (AI) y un rayo que entra y sale del prisma (AA).
import { Informe, abrirAnimacion, abrirNavegador, congelarEn, enParalelo } from './support.mjs';

const browser = await abrirNavegador();
const informe = new Informe();

async function laberinto(page) {
    for (let ms = 0; ms <= 8000; ms += 100) {
        await congelarEn(page, ms);
        const choca = await page.evaluate(() => {
            const bola = document.querySelector('.ball').getBoundingClientRect();
            const [x, y, radio] = [bola.x + bola.width / 2, bola.y + bola.height / 2, bola.width / 2];
            return [...document.querySelectorAll('.maze line')].some(linea => {
                const pared = linea.getBoundingClientRect();
                const dx = Math.max(pared.left - x, 0, x - pared.right);
                const dy = Math.max(pared.top - y, 0, y - pared.bottom);
                return Math.hypot(dx, dy) < radio;
            });
        });
        if (choca) return informe.falla(`J: la bola atraviesa una pared a los ${ms} ms`);
    }
}

// Dos ruedas vecinas se tocan (sus círculos primitivos son tangentes) y ningún diente de una entra en la otra.
const engranajes = (id) => async (page) => {
    for (let ms = 0; ms <= 1500; ms += 75) {
        await congelarEn(page, ms);
        const encimados = await page.evaluate(() => {
            const ruedas = [...document.querySelectorAll('.gear')];
            return ruedas.slice(1).map((rueda, i) => {
                const otra = ruedas[i];
                const aOtra = otra.getScreenCTM().inverse().multiply(rueda.getScreenCTM());
                const largo = rueda.getTotalLength();
                return Array.from({ length: 1500 }, (_, n) => rueda.getPointAtLength(largo * n / 1500).matrixTransform(aOtra))
                    .filter(punto => otra.isPointInFill(punto)).length;
            });
        });
        if (encimados.some(n => n > 0)) return informe.falla(`${id}: a los ${ms} ms los dientes se enciman (${encimados.join(', ')} puntos de 1500)`);
    }
    const sentidos = await page.$$eval('.gear', ruedas => ruedas.map(r => r.style.animationDirection));
    if (sentidos.some((s, i) => s === sentidos[i + 1])) informe.falla(`${id}: dos ruedas que se tocan giran hacia el mismo lado`);
};

async function espiral(page) {
    const radios = await page.$eval('.spiral-arm', brazo => brazo.getAttribute('d').slice(1).split('L').map(p => Math.hypot(...p.split(',').map(Number))));
    if (radios.some((r, i) => i && r <= radios[i - 1])) informe.falla('N: el trazo no se aleja siempre del centro: no es una espiral');
}

async function fractal(page) {
    const ramas = await page.$$eval('.ray', lineas => lineas.map(l => ['x1', 'y1', 'x2', 'y2'].map(a => (Math.round(l.getAttribute(a) * 1000) || 0))));
    const puntas = new Set(['0,0', ...ramas.map(([, , x, y]) => `${x},${y}`)]);
    const sueltas = ramas.filter(([x, y]) => !puntas.has(`${x},${y}`));
    informe.igual('X: ramas que no salen de otra', sueltas.length, 0);
    informe.igual('X: ramas (8 rayos que se dividen en dos tres veces)', ramas.length, 8 * (1 + 2 + 4 + 8));
}

async function panal(page) {
    await congelarEn(page, 0);
    const distancias = await page.$$eval('.hexagon', hexagonos => {
        const centros = hexagonos.map(h => { const c = h.getBoundingClientRect(); return [(c.x + c.width / 2) / c.width, (c.y + c.height / 2) / c.width]; });
        return centros.map((a, i) => Math.min(...centros.filter((_, j) => j !== i).map(b => Math.hypot(a[0] - b[0], a[1] - b[1]))));
    });
    informe.igual('Y: hexágonos', distancias.length, 19);
    if (Math.max(...distancias) - Math.min(...distancias) > 0.02) informe.falla('Y: los hexágonos no quedan a la misma distancia');
    if (distancias.some(d => d < 1 || d > 1.15)) informe.falla('Y: los hexágonos se enciman o quedan sueltos');
}

async function espejos(page) {
    const reflejos = await page.$$eval('.mirror', espejos => espejos.map(e => e.querySelectorAll('.reflection').length));
    informe.igual('AD: reflejos dentro de cada espejo', reflejos, [7, 7]);
}

async function telarana(page) {
    informe.igual('AI: nudos e hilos', await page.evaluate(() => ['.web-node', '.web-line'].map(s => document.querySelectorAll(s).length)), [40, 72]);
}

async function red(page) {
    const sueltos = await page.evaluate(() => {
        const extremos = [...document.querySelectorAll('.network-line')].flatMap(l => [[l.x1, l.y1], [l.x2, l.y2]].map(p => p.map(c => c.baseVal.value).join()));
        return [...document.querySelectorAll('.network-node')].filter(n => !extremos.includes(`${n.getAttribute('cx')},${n.getAttribute('cy')}`)).length;
    });
    informe.igual('AE: nodos sin conectar', sueltos, 0);

    const posiciones = async (ms) => {
        await congelarEn(page, ms);
        return page.$$eval('.data-packet', datos => datos.map(d => { const c = d.getBoundingClientRect(); return `${Math.round(c.x)},${Math.round(c.y)}`; }));
    };
    const antes = await posiciones(0);
    const despues = await posiciones(700);
    informe.igual('AE: datos en viaje, uno por conexión', antes.length, await page.locator('.network-line').count());
    informe.igual('AE: datos quietos', antes.filter((p, i) => p === despues[i]).length, 0);
}

async function prisma(page) {
    const fuera = await page.evaluate(() => {
        const cristal = document.querySelector('.prism');
        const punto = (rayo, fin) => rayo.getPointAtLength(fin ? rayo.getTotalLength() : 0);
        const [entrada, ...colores] = document.querySelectorAll('.light-ray');
        const enBorde = (p) => cristal.isPointInStroke(p);
        return [enBorde(punto(entrada, true)), colores.length === 6, ...colores.map(c => {
            const [origen, salida] = c.getAttribute('d').match(/[\d.]+,[\d.]+/g).map(p => new DOMPoint(...p.split(',').map(Number)));
            return enBorde(origen) && enBorde(salida);
        })].filter(bien => !bien).length;
    });
    informe.igual('AA: rayos que no entran o no salen por el borde del prisma', fuera, 0);
}

const escenas = { j: laberinto, t: engranajes('T'), ab: engranajes('AB'), n: espiral, x: fractal, y: panal, ad: espejos, ae: red, ai: telarana, aa: prisma };
await enParalelo(Object.keys(escenas), async (id) => {
    const page = await abrirAnimacion(browser, id);
    await informe.probar(id.toUpperCase(), () => escenas[id](page));
    await page.close();
});
await browser.close();

informe.terminar('dibujo de las escenas', `${Object.keys(escenas).join(', ').toUpperCase()} dibujan lo que dice su nombre`);
