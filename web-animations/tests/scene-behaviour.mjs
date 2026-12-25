// Lo que hacen las animaciones con lógica propia, y que ninguna escena tape el título ni se corte en un teléfono.
import { Informe, abrirAnimacion, abrirNavegador, congelarEn, enParalelo, paginasDeAnimacion } from './support.mjs';

const browser = await abrirNavegador();
const informe = new Informe();

const rotacion = (page, selector) => page.$eval(selector, e => {
    const { a, b } = new DOMMatrix(getComputedStyle(e).transform);
    return Math.round((Math.atan2(b, a) * 180 / Math.PI + 360) % 360);
});

const escenas = {
    // B: el rectángulo conserva la proporción áurea en cualquier pantalla.
    async b(page) {
        for (const [width, height] of [[390, 844], [1280, 720], [844, 390]]) {
            await page.setViewportSize({ width, height });
            const proporcion = await page.$eval('.golden-rectangle', e => e.offsetWidth / e.offsetHeight);
            if (Math.abs(proporcion - 1.618) > 0.02) informe.falla(`B a ${width}×${height}: el rectángulo mide ${proporcion.toFixed(2)}:1`);
        }
    },
    // B y G: en pausa, al achicar la pantalla las bolas siguen dentro (y en B, sin pisar el borde).
    ...Object.fromEntries([['b', '.golden-rectangle', '.ball'], ['g', 'body', '.particle']].map(([id, caja, bolas]) => [`${id} en pausa`, async (page) => {
        await page.evaluate(() => { toggle.pause(); for (const o of manager.objects) { o.x = o.bounds.width - o.radius; o.y = o.bounds.height - o.radius; o.render(); } });
        for (const [width, height] of [[1280, 720], [390, 700]]) {
            await page.setViewportSize({ width, height });
            // El «resize» se atiende antes del siguiente cuadro: con dos cuadros ya pasó, aunque la máquina vaya lenta.
            await page.evaluate(() => new Promise(listo => requestAnimationFrame(() => requestAnimationFrame(listo))));
            const fuera = await page.evaluate(([caja, bolas]) => {
                const c = document.querySelector(caja), r = c.getBoundingClientRect();
                const [ancho, alto] = c === document.body ? [innerWidth, innerHeight] : [r.left + c.clientLeft + c.clientWidth, r.top + c.clientTop + c.clientHeight];
                return Math.max(...[...document.querySelectorAll(bolas)].map(e => e.getBoundingClientRect()).map(b => Math.max(b.right - ancho, b.bottom - alto)));
            }, [caja, bolas]);
            if (fuera > 0.5) informe.falla(`${id.toUpperCase()} en pausa a ${width}×${height}: una bola se sale ${fuera.toFixed(0)} px`);
        }
    }])),
    // C: cada cara se lee del derecho y se ve cuando le toca (la 2 tapaba siempre a la 1).
    async c(page) {
        for (const [ms, texto] of [[0, 'Página 1'], [2000, 'Página 2']]) {
            await congelarEn(page, ms);
            informe.igual(`C a los ${ms} ms`, await page.evaluate(() => document.elementFromPoint(500, 400).textContent.trim()), texto);
        }
    },
    // D y H: ni el cubo ni la hoja pasan por encima del título o del botón.
    async d(page) {
        for (let ms = 0; ms < 6000; ms += 150) {
            await congelarEn(page, ms);
            const tapa = await page.evaluate(() => {
                const [titulo, boton] = ['.info-panel', '.control-btn'].map(s => document.querySelector(s).getBoundingClientRect());
                return [...document.querySelectorAll('.cube-face')].map(c => c.getBoundingClientRect()).some(c => c.top < titulo.bottom || c.bottom > boton.top);
            });
            if (tapa) return informe.falla(`D: el cubo tapa el título o el botón a los ${ms} ms`);
        }
    },
    async h(page) {
        informe.igual('H: la hoja no sale de su escena', await page.$eval('.leaf-container', e => getComputedStyle(e).overflow), 'hidden');
    },
    // E: cinco filas, de cinco bloques a uno.
    async e(page) {
        informe.igual('E: bloques por fila', await page.$$eval('.pyramid-row', filas => filas.map(f => f.children.length)), [5, 4, 3, 2, 1]);
    },
    // F: pasa por las cuatro figuras sin saltos.
    async f(page) {
        const { salto, vertices } = await page.evaluate(() => {
            manager.pause();
            const [figura] = manager.objects;
            const radios = () => figura.path.getAttribute('d').slice(1, -1).split('L').map(p => { const [x, y] = p.split(',').map(Number); return Math.hypot(x - 100, y - 100); });
            const picos = (r) => r.filter((v, i) => v > r.at(i - 1) + 0.01 && v > r[(i + 1) % r.length] + 0.01).length;
            figura.step = 0; figura.render();
            const vertices = [picos(radios())];
            let salto = 0, antes = radios();
            for (let paso = 1; paso <= 480; paso++) {
                figura.update();
                const ahora = radios();
                salto = Math.max(salto, ...ahora.map((r, i) => Math.abs(r - antes[i])));
                antes = ahora;
                if (paso % 120 === 0) vertices.push(picos(ahora));
            }
            return { salto, vertices };
        });
        informe.igual('F: vértices de cada figura', vertices, [0, 4, 3, 6, 0]);
        if (salto > 2) informe.falla(`F: el borde salta ${salto.toFixed(1)} de un cuadro al siguiente`);
    },
    // S: caen en orden, cada una queda apoyada y la última, acostada; ninguna sale de la caja.
    async s(page) {
        await page.evaluate(() => toggle.pause()); // si no, a los 3 s la secuencia pone fichas nuevas en plena medida
        await congelarEn(page, 2500);
        const [angulo, ultimo, fuera] = [await rotacion(page, '.domino'), await rotacion(page, '.domino:last-child'),
            await page.evaluate(() => { const caja = document.querySelector('.domino-container').getBoundingClientRect(); return [...document.querySelectorAll('.domino')].map(d => d.getBoundingClientRect()).filter(d => d.left < caja.left || d.right > caja.right || d.bottom > caja.bottom).length; })];
        informe.igual('S: ángulo de la primera y de la última', [angulo, ultimo], [71, 90]);
        informe.igual('S: fichas fuera de la caja', fuera, 0);
    },
    // U: a los 6 s, el segundero da una vuelta, el minutero 36° y la aguja de las horas 3°.
    async u(page) {
        const duracion = await page.evaluate(() => Object.fromEntries(document.getAnimations().map(a => [a.effect.target.classList[1] ?? a.effect.target.className, a.effect.getTiming().duration])));
        const [horas, minutos, segundos] = Object.values(duracion).sort((a, b) => b - a);
        informe.igual('U: vueltas del segundero por minuto y del minutero por hora', [minutos / segundos, horas / minutos], [10, 12]);
    },
    // AJ: la arena que falta arriba está abajo, y el final del ciclo es igual a su principio dado vuelta.
    async aj(page) {
        const nivel = () => page.evaluate(() => ['.sand-top', '.sand-bottom'].map(s => new DOMMatrix(getComputedStyle(document.querySelector(s)).transform).f));
        for (const ms of [0, 3000, 6000, 9000, 11999]) {
            await congelarEn(page, ms);
            const [arriba, abajo] = await nivel();
            if (Math.abs(arriba + abajo - 95) > 0.1) informe.falla(`AJ: a los ${ms} ms falta o sobra arena (${arriba} y ${abajo})`);
        }
        informe.igual('AJ: al terminar, el reloj está dado vuelta', await rotacion(page, '.hourglass'), 180);
    },
};
// Los emisores (W, AH, AJ) borran lo que ya terminó: en 10 s no se acumula nada.
const EMISORES = { w: ['.wave', 6], ah: ['.falling-star', 27], aj: ['.sand-grain', 16] };

await Promise.all([
    enParalelo(Object.keys(escenas), async (id) => {
        const page = await abrirAnimacion(browser, id.split(' ')[0]);
        await informe.probar(id.toUpperCase(), () => escenas[id](page));
        await page.close();
    }),
    enParalelo(Object.keys(EMISORES), async (id) => {
        const [selector, maximo] = EMISORES[id];
        const page = await abrirAnimacion(browser, id);
        await page.waitForTimeout(10_000);
        const vivos = await page.locator(selector).count();
        if (vivos === 0 || vivos > maximo) informe.falla(`${id.toUpperCase()}: tras 10 s hay ${vivos} ${selector} (se esperaba de 1 a ${maximo})`);
        await page.close();
    }),
    enParalelo(paginasDeAnimacion().map(f => f.slice(10, -5)), async (id) => {
        for (const width of [320, 390]) {
            const page = await abrirAnimacion(browser, id, { width, height: 844 });
            const anchas = await page.$$eval('body > *', hijos => hijos.filter(h => h.tagName !== 'SCRIPT').map(h => [h.className.baseVal ?? h.className, h.offsetWidth ?? h.clientWidth]).filter(([, w]) => w > innerWidth));
            for (const [clase, ancho] of anchas) informe.falla(`${id.toUpperCase()} a ${width} px: ${clase} mide ${ancho} px y se corta`);
            await page.close();
        }
    }),
]);
await browser.close();

informe.terminar('comportamiento de las escenas', `${Object.keys(escenas).join(', ').toUpperCase()}, los emisores y las 36 en un teléfono`);
