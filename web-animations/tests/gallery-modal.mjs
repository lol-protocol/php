// El modal de detalles de la galería (src/animations/index.html) se cierra con la ×, con un clic en el fondo y con Escape,
// y un clic dentro del contenido no lo cierra. Antes solo cerraba con Escape: el modal cuelga de <body>, fuera de las
// tarjetas, y el manejador de clics salía si el clic no caía en una tarjeta.
// También es un diálogo accesible: role y aria-modal, el foco entra en él, Tab da la vuelta dentro y el foco vuelve al
// botón que lo abrió; y «Copiar iframe» avisa de que copió.
import { ANIMACIONES, Informe, abrirNavegador, urlDe } from './support.mjs';

const browser = await abrirNavegador();
const context = await browser.newContext({ viewport: { width: 1000, height: 700 } });
await context.grantPermissions(['clipboard-read', 'clipboard-write']).catch(() => {});
const page = await context.newPage();
const informe = new Informe();
informe.vigilar(page);
await page.goto(urlDe(ANIMACIONES, 'index.html'), { waitUntil: 'load' });
await page.waitForSelector('[data-anim-id] .view-details-btn');

const abiertos = () => page.$$eval('.modal-overlay', modales => modales.length);
// Cada caso parte sin modal: si uno falla, el siguiente no se queda esperando detrás del anterior.
const abrir = async () => { await page.evaluate(() => document.querySelectorAll('.modal-overlay').forEach(m => m.remove())); await page.click('[data-anim-id] .view-details-btn'); await page.waitForSelector('.modal-overlay.active'); };
const esperarCierre = () => page.waitForFunction(() => document.querySelectorAll('.modal-overlay').length === 0, null, { timeout: 2000 }).then(() => true, () => false);

const medido = {};
const fondo = () => page.evaluate(() => getComputedStyle(document.body).overflowY);
await abrir();
medido.abre = await abiertos();
medido.fondoAbierto = await fondo();

await page.click('.modal-content .modal-body');           // dentro del contenido: no cierra
await page.waitForTimeout(450);
medido.contenidoNoCierra = await abiertos();

await page.click('.modal-close');
medido.cierraConLaX = await esperarCierre();
medido.fondoCerrado = await fondo();

// Accesibilidad: un diálogo con nombre, el foco dentro, Tab que da la vuelta y el foco que vuelve.
await abrir();
medido.dialogo = await page.$eval('.modal-content', m => ({
    role: m.getAttribute('role'), modal: m.getAttribute('aria-modal'),
    nombre: document.getElementById(m.getAttribute('aria-labelledby'))?.textContent.trim().length > 0,
}));
medido.focoAlAbrir = await page.evaluate(() => document.activeElement.className);
medido.etiquetaDeLaX = await page.$eval('.modal-close', b => b.getAttribute('aria-label'));
medido.etiquetaDelCodigo = await page.$eval('.modal-content textarea', t => Boolean(t.getAttribute('aria-label')));
const total = await page.$$eval('.modal-content button, .modal-content a[href], .modal-content textarea', e => e.length);
let salioDelModal = false;
for (let i = 0; i < total + 2; i++) {
    await page.keyboard.press('Tab');
    if (!await page.evaluate(() => document.querySelector('.modal-content').contains(document.activeElement))) salioDelModal = true;
}
medido.tabSeQuedaDentro = !salioDelModal;
await page.keyboard.press('Shift+Tab');
medido.mayusTabSeQuedaDentro = await page.evaluate(() => document.querySelector('.modal-content').contains(document.activeElement));

// «Copiar iframe»: avisa de que copió.
await page.click('.modal-content .copy-btn');
await page.waitForTimeout(150);
medido.copiarIframe = await page.$eval('.modal-content .copy-btn', b => b.textContent);

// Sin la API del portapapeles (página no segura) se copia con un campo oculto, que no puede quedarse el foco.
await page.evaluate(() => { navigator.clipboard.writeText = () => Promise.reject(new Error('sin permiso')); });
await page.focus('.modal-content .copy-btn');
await page.keyboard.press('Enter');
await page.waitForTimeout(150);
medido.focoTrasCopiar = await page.evaluate(() => document.activeElement.classList.contains('copy-iframe-btn'));

await page.keyboard.press('Escape');
await esperarCierre();
medido.focoAlCerrar = await page.evaluate(() => document.activeElement.className);

await abrir();
await page.mouse.click(5, 5);                              // el fondo, fuera del contenido
medido.cierraConElFondo = await esperarCierre();

await abrir();
await page.keyboard.press('Escape');
medido.cierraConEscape = await esperarCierre();

// Cerrar y reabrir antes de que el primero termine de irse: Escape cierra el nuevo, no otra vez el viejo.
await abrir();
await page.keyboard.press('Escape');
await page.keyboard.press('Enter');                        // el foco volvió al botón que lo abrió
medido.reabre = await page.$$eval('.modal-overlay:not(.closing)', m => m.length);
await page.keyboard.press('Escape');
medido.cierraElReabierto = await esperarCierre();

await browser.close();

informe.igual('el modal se abre', medido.abre, 1);
informe.igual('con el modal abierto la página de atrás no se desplaza', medido.fondoAbierto, 'hidden');
informe.igual('al cerrarlo vuelve a desplazarse', medido.fondoCerrado === 'hidden', false);
informe.igual('un clic dentro del contenido no lo cierra', medido.contenidoNoCierra, 1);
informe.igual('la × lo cierra', medido.cierraConLaX, true);
informe.igual('un clic en el fondo lo cierra', medido.cierraConElFondo, true);
informe.igual('Escape lo cierra', medido.cierraConEscape, true);
informe.igual('se reabre enseguida', medido.reabre, 1);
informe.igual('Escape cierra el reabierto', medido.cierraElReabierto, true);
informe.igual('es un diálogo modal con nombre', medido.dialogo, { role: 'dialog', modal: 'true', nombre: true });
informe.igual('el foco entra en el modal', medido.focoAlAbrir, 'modal-close');
informe.igual('la × tiene nombre accesible', medido.etiquetaDeLaX, 'Cerrar');
informe.igual('el cuadro del código tiene nombre accesible', medido.etiquetaDelCodigo, true);
informe.igual('Tab no sale del modal', medido.tabSeQuedaDentro, true);
informe.igual('Mayús+Tab no sale del modal', medido.mayusTabSeQuedaDentro, true);
informe.igual('Copiar iframe avisa', medido.copiarIframe, '✅ Copiado!');
informe.igual('copiar sin la API no pierde el foco', medido.focoTrasCopiar, true);
informe.igual('el foco vuelve al botón que abrió el modal', medido.focoAlCerrar, 'action-btn view-details-btn');

informe.terminar('modal de la galería', 'cierre, diálogo accesible y «Copiar iframe»');
