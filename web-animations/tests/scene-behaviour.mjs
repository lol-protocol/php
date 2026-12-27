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
    // AC: treinta estrellas, repartidas dentro de la nebulosa y cada una con su rumbo.
    async ac(page) {
        const estrellas = await page.$$eval('.star', s => s.map(e => [parseFloat(e.style.left), parseFloat(e.style.top), e.style.getPropertyValue('--tx'), e.style.getPropertyValue('--ty')]));
        informe.igual('AC: estrellas', estrellas.length, 30);
        informe.igual('AC: estrellas fuera de la nebulosa', estrellas.filter(([x, y]) => !(x >= 0 && x <= 100 && y >= 0 && y <= 100)).length, 0);
        informe.igual('AC: rumbos distintos', new Set(estrellas.map(([, , tx, ty]) => tx + ty)).size, 30);
    },
    // AH: las estrellas parpadean: su opacidad vuelve a subir mientras caen.
    async ah(page) {
        await page.waitForSelector('.falling-star');
        const opacidades = await page.evaluate(() => document.querySelector('.falling-star').getAnimations()[0]
            .effect.getKeyframes().map(k => Number(k.opacity)));
        informe.igual('AH: el brillo es intermitente', opacidades.some((o, i) => i > 0 && o > opacidades[i - 1]), true);
    },
    // P: la tela se mueve cambiando el atributo `d` (animarlo por CSS no funciona en Safari).
    async p(page) {
        const forma = () => page.$eval('#fabricPath', p => p.getAttribute('d'));
        const antes = await forma();
        await page.waitForTimeout(300);
        informe.igual('P: la tela cambia de forma', await forma() !== antes, true);
        await page.click('.control-btn');
        const quieta = await forma();
        await page.waitForTimeout(200);
        informe.igual('P: en pausa no cambia', await forma(), quieta);
    },
    // AF: seis anillos concéntricos y doce puntos a la misma distancia del centro, entre el segundo y el tercero.
    async af(page) {
        const { anillos, puntos } = await page.evaluate(() => {
            const caja = document.querySelector('.mandala-container');
            const ancho = caja.offsetWidth;
            return {
                anillos: [...caja.querySelectorAll('.mandala-ring')].map(a => a.offsetWidth / 2 / ancho),
                puntos: [...caja.querySelectorAll('.mandala-dot')].map(p => Math.hypot(parseFloat(p.style.left) - 50, parseFloat(p.style.top) - 50) / 100),
            };
        });
        informe.igual('AF: anillos y puntos', [anillos.length, puntos.length], [6, 12]);
        if (!anillos.every((r, i) => i === 0 || r < anillos[i - 1])) informe.falla('AF: los anillos no van de mayor a menor');
        if (!puntos.every(r => r < anillos[1] && r > anillos[2])) informe.falla(`AF: los puntos no quedan entre el segundo y el tercer anillo (${puntos[0]})`);
    },
    // AG: en un mismo instante los peldaños están girados de forma distinta; si no, no hay hélice.
    async ag(page) {
        await congelarEn(page, 6000);
        const giros = await page.$$eval('.dna-rung', r => r.map(e => Math.round(new DOMMatrix(getComputedStyle(e).transform).m11 * 1000)));
        informe.igual('AG: peldaños', giros.length, 14);
        if (new Set(giros).size < 7) informe.falla(`AG: los peldaños giran a la vez (${new Set(giros).size} posiciones)`);
    },
    // K: siete barras desfasadas, a distinta altura en el mismo instante.
    async k(page) {
        await congelarEn(page, 2000);
        const alturas = await page.$$eval('.bar', b => b.map(e => Math.round(e.getBoundingClientRect().height)));
        informe.igual('K: barras', alturas.length, 7);
        if (new Set(alturas.slice(0, 5)).size !== 5) informe.falla(`K: las cinco primeras barras no van desfasadas (${alturas})`);
    },
    // M: seis filas de diez, y la ola avanza en diagonal (el retraso depende de fila + columna).
    async m(page) {
        const puntos = await page.$$eval('.dot', d => d.map(e => [e.offsetLeft, e.offsetTop, Math.round(parseFloat(e.style.animationDelay) * 10)]));
        const columnas = [...new Set(puntos.map(p => p[0]))].sort((a, b) => a - b);
        const filas = [...new Set(puntos.map(p => p[1]))].sort((a, b) => a - b);
        informe.igual('M: puntos, columnas y filas', [puntos.length, columnas.length, filas.length], [60, 10, 6]);
        informe.igual('M: puntos fuera de la diagonal', puntos.filter(([x, y, retraso]) => retraso !== columnas.indexOf(x) + filas.indexOf(y)).length, 0);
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
            const anchas = await page.$$eval('.animation-main > *', hijos => hijos.filter(h => h.tagName !== 'SCRIPT').map(h => [h.className.baseVal ?? h.className, h.offsetWidth ?? h.clientWidth]).filter(([, w]) => w > innerWidth));
            for (const [clase, ancho] of anchas) informe.falla(`${id.toUpperCase()} a ${width} px: ${clase} mide ${ancho} px y se corta`);
            await page.close();
        }
    }),
]);
await browser.close();

informe.terminar('comportamiento de las escenas', `${Object.keys(escenas).join(', ').toUpperCase()}, los emisores y las 36 en un teléfono`);
