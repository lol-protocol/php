// Lo que comparten las pruebas automáticas: las rutas del proyecto, abrir Chromium y contar problemas.
import { chromium } from 'playwright';
import { readdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

export const RAIZ = join(dirname(fileURLToPath(import.meta.url)), '..');
export const ANIMACIONES = join(RAIZ, 'src', 'animations');
export const HELPERS = join(RAIZ, 'src', 'helpers');

export const urlDe = (...partes) => pathToFileURL(join(...partes)).href;
export const paginasDeAnimacion = () => readdirSync(ANIMACIONES).filter(f => /^animacion-[a-z]+\.html$/.test(f)).sort();

// CHROMIUM = un Chromium ya instalado (los contenedores de la nube traen otra version que la que baja Playwright).
export const abrirNavegador = () => chromium.launch(process.env.CHROMIUM ? { executablePath: process.env.CHROMIUM } : {});

export async function enParalelo(elementos, tarea, cuantos = 6) {
    const pendientes = [...elementos];
    await Promise.all(Array.from({ length: cuantos }, async () => {
        while (pendientes.length) await tarea(pendientes.shift());
    }));
}

export class Informe {
    problemas = [];

    falla(problema) {
        this.problemas.push(problema);
    }

    igual(cosa, obtenido, esperado) {
        const [a, b] = [obtenido, esperado].map(valor => JSON.stringify(valor));
        if (a !== b) this.falla(`${cosa}: ${a} en vez de ${b}`);
    }

    // Un error dentro de una prueba es un fallo suyo: las demás siguen.
    async probar(nombre, prueba) {
        try {
            await prueba();
        } catch (error) {
            this.falla(`${nombre}: ${error.message.split('\n')[0]}`);
        }
    }

    vigilar(page) {
        page.on('pageerror', err => this.falla(`JS: ${err.message}`));
        page.on('console', msg => { if (msg.type() === 'error') this.falla(`console: ${msg.text()}`); });
    }

    // Imprime el resultado y termina el proceso: 1 si hubo problemas.
    terminar(nombre, detalle) {
        const bien = this.problemas.length === 0;
        console.log(bien ? `✓ ${nombre}: ${detalle}` : `✗ ${nombre}`);
        this.problemas.sort().forEach(p => console.log(`    ${p}`));
        process.exit(bien ? 0 : 1);
    }
}

// Abre una animación y la deja quieta; congelarEn(page, ms) la lleva a un instante de su ciclo CSS.
export async function abrirAnimacion(browser, id, viewport = { width: 1000, height: 800 }) {
    const page = await browser.newPage({ viewport });
    await page.goto(urlDe(ANIMACIONES, `animacion-${id}.html`), { waitUntil: 'load' });
    return page;
}

export const congelarEn = (page, ms) => page.evaluate(ahora => document.getAnimations()
    .forEach(a => { a.pause(); a.currentTime = ahora; }), ms);
