// Los alternadores de common.js, la red radial y la plantilla de secuencias. Esta prueba fija lo que no ve el smoke test:
//  - toggle() corre el callback de SequenceToggle una vez al reanudar, no dos (pause() y resume() ya hacen su parte), y
//    ParticleEmitterToggle arranca un solo emisor;
//  - createRadialWeb cierra cada anillo: tantas líneas como puntos, más las radiales entre capas;
//  - el código que genera jsSequenceAnimation se carga junto a common.js (no vuelve a declarar SequenceToggle);
//  - la página que genera htmlBase enlaza archivos que existen, y ManagerToggle pausa y reanuda su AnimationManager;
//  - AnimationManager en pausa no actualiza ni pide cuadros, y al reanudar retoma; stop() permite volver a arrancar.
import { ANIMACIONES, HELPERS, Informe, abrirNavegador } from './support.mjs';
import { existsSync } from 'node:fs';
import { join } from 'node:path';

const browser = await abrirNavegador();
const page = await browser.newPage();
const informe = new Informe();
informe.vigilar(page);
await page.setContent('<button>Pausar/Reanudar</button><svg id="web"></svg>');
await page.addScriptTag({ path: join(HELPERS, 'common.js') });
await page.addScriptTag({ path: join(HELPERS, 'animation-templates.js') });

const medido = await page.evaluate(async () => {
    const r = {};

    let llamadas = 0;
    const secuencia = new SequenceToggle(() => llamadas++, 1e6);
    secuencia.scheduleNext();                 // como en las páginas: el ciclo ya está en marcha
    llamadas = 0;
    secuencia.toggle();                       // pausa
    r.alPausar = llamadas;
    secuencia.toggle();                       // reanuda
    r.alReanudar = llamadas;
    secuencia.pause();
    llamadas = 0;
    secuencia.resume();
    r.conResume = llamadas;
    secuencia.pause();
    r.temporizadorTrasPausa = secuencia.timeoutId;

    // Pausada a mitad de ciclo: el siguiente llega con lo que faltaba, ni antes ni desde cero.
    let ciclos = 0;
    const espera = (ms) => new Promise(listo => setTimeout(listo, ms));
    const corta = new SequenceToggle(() => ciclos++, 600);
    corta.scheduleNext();
    await espera(400); corta.pause(); await espera(300); corta.resume();
    ciclos = 0;
    await espera(50);
    const antes = ciclos;
    await espera(350);
    r.continua = [antes, ciclos];
    corta.pause();

    // Un emisor: se cuentan los setInterval que abre toggle().
    const abiertos = [];
    const original = window.setInterval;
    window.setInterval = (...args) => { const id = original(...args); abiertos.push(id); return id; };
    const emisor = new ParticleEmitterToggle(() => {}, 1e6);
    emisor.toggle();                          // pausa
    emisor.toggle();                          // reanuda
    r.emisoresAlReanudar = abiertos.length;
    emisor.pause();
    window.setInterval = original;

    // Con la pestaña oculta no se emite: las animaciones no avanzan y lo emitido no se borraría.
    let emitidos = 0;
    Object.defineProperty(document, 'hidden', { configurable: true, value: true });
    const oculto = new ParticleEmitterToggle(() => emitidos++, 10);
    oculto.startEmitting();
    await new Promise(resolve => setTimeout(resolve, 80));
    r.emitidosOculta = emitidos;
    delete document.hidden;
    await new Promise(resolve => setTimeout(resolve, 80));
    r.emiteAlVolver = emitidos > 0;
    oculto.pause();

    const svg = document.getElementById('web');
    SVGPatterns.createRadialWeb(svg, 0, 0, 3, 6);
    const lineas = [...svg.querySelectorAll('line')];
    // 3 capas de 6 puntos: 18 lados de anillo y 2 capas con 6 radiales hacia dentro.
    r.lineas = lineas.length;
    const primera = lineas.filter(l => l.getAttribute('x2') === lineas[0].getAttribute('x1') && l.getAttribute('y2') === lineas[0].getAttribute('y1'));
    r.cierraElAnillo = primera.length > 0;

    // Código generado por la plantilla, cargado después de common.js como en una página real.
    window.build = () => { window.construido = (window.construido ?? 0) + 1; };
    const codigo = AnimationTemplate.jsSequenceAnimation('build', 1e6);
    r.plantilla = { declaraLaClase: /class\s+SequenceToggle/.test(codigo) };
    const script = document.createElement('script');
    script.textContent = codigo;
    document.body.appendChild(script);
    r.plantilla.construyo = window.construido;
    if (typeof toggle !== 'undefined') toggle.pause();

    const pagina = new DOMParser().parseFromString(AnimationTemplate.htmlBase('a', 'Título', 'Descripción', ''), 'text/html');
    r.enlaces = [...pagina.querySelectorAll('link, script')].map(e => e.getAttribute('href') ?? e.getAttribute('src'));

    const gestionado = new AnimationManager([]);
    const conGestor = new ManagerToggle(gestionado);
    r.gestor = [];
    for (const accion of ['toggle', 'toggle', 'pause', 'resume']) { conGestor[accion](); r.gestor.push(gestionado.isRunning); }

    // Las plantillas de elementos y de física generan código que corre sobre un contenedor.
    r.plantillas = [['cajas', AnimationTemplate.jsCreateElements(3, 'caja', 'cajas')],
        ['bolas', AnimationTemplate.jsPhysicsObjects(2, 5, 'bolas')]].map(([id, js]) => {
        const contenedor = createDiv('');
        contenedor.id = id;
        contenedor.style.cssText = 'position:relative;width:100px;height:100px';
        document.body.appendChild(contenedor);
        new Function(`${js}\ntoggle.pause();`)();
        return contenedor.children.length;
    });
    try { createAnimatedElements(1, 'x', '#no-existe'); } catch (error) { r.sinContenedor = true; }

    r.cascada = [generateCascadeDelay(0), generateCascadeDelay(2), generateCascadeDelay(2, 0.5)];
    r.requerido = requireElement('#web') === svg;
    try { requireElement('#no-existe'); } catch (error) { r.faltante = error.message; }

    // AnimationManager: se cuentan las actualizaciones y los pedidos de cuadro.
    const cuadro = () => new Promise(listo => setTimeout(listo, 60));
    let pedidos = 0;
    const requestOriginal = window.requestAnimationFrame.bind(window);
    window.requestAnimationFrame = (fn) => { pedidos++; return requestOriginal(fn); };
    let cuenta = 0;
    const manager = new AnimationManager([{ update() { cuenta++; } }]);
    manager.start();
    await cuadro(); await cuadro();
    r.corriendo = cuenta > 0;
    manager.pause();
    const alPausar = { cuenta, pedidos };
    await cuadro(); await cuadro(); await cuadro();
    r.enPausa = { actualizaciones: cuenta - alPausar.cuenta, pedidos: pedidos - alPausar.pedidos };
    manager.resume();
    const alReanudar = cuenta;
    await cuadro(); await cuadro();
    r.reanuda = cuenta > alReanudar;
    manager.stop();
    const alParar = cuenta;
    await cuadro(); await cuadro();
    r.stopPara = cuenta === alParar;
    manager.start();                                   // tras stop() se puede volver a arrancar
    await cuadro(); await cuadro();
    r.arrancaDeNuevo = cuenta > alParar;
    manager.pause();
    window.requestAnimationFrame = requestOriginal;  // `const toggle` del script generado no es propiedad de window
    return r;
});

await browser.close();

informe.igual('callback al pausar', medido.alPausar, 0);
informe.igual('reanudar a mitad de ciclo no repite el callback', medido.alReanudar, 0);
informe.igual('resume() tampoco', medido.conResume, 0);
informe.igual('el ciclo pausado termina cuando le tocaba', medido.continua, [0, 1]);
informe.igual('temporizador tras pausar', medido.temporizadorTrasPausa, null);
informe.igual('emisores al reanudar con toggle()', medido.emisoresAlReanudar, 1);
informe.igual('con la pestaña oculta no se emite', medido.emitidosOculta, 0);
informe.igual('al volver a verla se emite', medido.emiteAlVolver, true);
informe.igual('líneas de 3 capas de 6 puntos', medido.lineas, 18 + 2 * 6);
informe.igual('el anillo se cierra', medido.cierraElAnillo, true);
informe.igual('la plantilla no declara SequenceToggle', medido.plantilla.declaraLaClase, false);
informe.igual('la plantilla corre su función una vez al cargarse', medido.plantilla.construyo, 1);
informe.igual('enlaces rotos en la página de htmlBase', medido.enlaces.filter(e => !existsSync(join(ANIMACIONES, e))), []);
informe.igual('ManagerToggle pausa y reanuda su AnimationManager', medido.gestor, [false, true, false, true]);
informe.igual('elementos que crean las plantillas', medido.plantillas, [3, 2]);
informe.igual('createAnimatedElements avisa del contenedor que falta', medido.sinContenedor, true);
informe.igual('generateCascadeDelay', medido.cascada, ['0s', '0.2s', '1s']);
informe.igual('requireElement encuentra el elemento', medido.requerido, true);
informe.igual('requireElement avisa del que falta', medido.faltante, 'Animation setup failed: #no-existe not found');
informe.igual('AnimationManager corre', medido.corriendo, true);
informe.igual('AnimationManager en pausa no actualiza ni pide cuadros', medido.enPausa, { actualizaciones: 0, pedidos: 0 });
informe.igual('AnimationManager reanuda', medido.reanuda, true);
informe.igual('stop() detiene', medido.stopPara, true);
informe.igual('start() tras stop() arranca de nuevo', medido.arrancaDeNuevo, true);

informe.terminar('helpers de common.js', 'alternadores, red radial, plantillas y AnimationManager');
