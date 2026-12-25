// Las animaciones se adaptan a quien las mira:
//	- con «reducir movimiento» empiezan quietas y se mueven solo al pulsar «Reanudar» (B, G, S, AH y AJ no paraban);
//	- en una pantalla baja, el título y el botón se alcanzan desplazando (ocho quedaban cortadas en horizontal);
//	- la física va a la misma velocidad a 60, 120 y 144 Hz (a 120 iba al doble), sin saltos tras una pausa larga.
import { ANIMACIONES, Informe, abrirNavegador, enParalelo, paginasDeAnimacion, urlDe } from './support.mjs';

const PANTALLAS = [[667, 375], [844, 390], [320, 568], [1280, 720]];
const browser = await abrirNavegador();
const informe = new Informe();

// Dónde está y cómo es cada elemento: si dos fotos difieren, algo se movió.
const _foto = (page) => page.evaluate(() => JSON.stringify([...document.body.querySelectorAll('*')]
	.filter(e => !e.matches('.control-btn'))
	.map(e => [e.getBoundingClientRect().toJSON(), e.getAttribute('d'), getComputedStyle(e).opacity])));

const _seMueve = async (page, veces = 8) => {
	const primera = await _foto(page);
	for (let i = 0; i < veces; i++) {
		await page.waitForTimeout(300);
		if (await _foto(page) !== primera) return true;
	}
	return false;
};

const _probarMovimientoReducido = async (archivo) => {
	const page = await browser.newPage({ reducedMotion: 'reduce' });
	await page.goto(urlDe(ANIMACIONES, archivo), { waitUntil: 'load' });
	// Con «reducir movimiento» el CSS dura 0,01 ms, pero con la máquina cargada el primer cuadro tarda: se espera a
	// que terminen en vez de un tiempo fijo (daba falsos «se mueve»).
	await page.waitForFunction(() => document.getAnimations().every(a => a.playState !== 'running'));
	await page.waitForTimeout(200);
	if (await _seMueve(page)) informe.falla(`${archivo}: se mueve con «reducir movimiento»`);
	informe.igual(`${archivo}: botón al empezar quieta`, await page.textContent('.control-btn'), 'Reanudar');
	await page.click('.control-btn');
	if (!await _seMueve(page)) informe.falla(`${archivo}: «Reanudar» no la mueve`);
	await page.close();
};

// Desplaza con la rueda, como una persona: scrollIntoView() también mueve lo que tiene overflow: hidden.
const _probarPantallas = async (archivo) => {
	const page = await browser.newPage();
	await page.goto(urlDe(ANIMACIONES, archivo), { waitUntil: 'load' });
	for (const [width, height] of PANTALLAS) {
		await page.setViewportSize({ width, height });
		await page.mouse.move(width / 2, height / 2);
		await page.mouse.wheel(0, -5000);
		await page.waitForTimeout(150);
		const arriba = await page.evaluate(() => document.querySelector('.info-panel').getBoundingClientRect().top);
		if (arriba < 0) informe.falla(`${archivo} a ${width}×${height}: el título queda ${-arriba.toFixed(0)} px por encima`);
		await page.mouse.wheel(0, 5000);
		await page.waitForTimeout(150);
		const abajo = await page.evaluate(() => document.querySelector('.control-btn').getBoundingClientRect().bottom - innerHeight);
		if (abajo > 0) informe.falla(`${archivo} a ${width}×${height}: el botón queda ${abajo.toFixed(0)} px por debajo`);
	}
	await page.close();
};

const paginas = paginasDeAnimacion();
await enParalelo(paginas, _probarMovimientoReducido);
await enParalelo(paginas, _probarPantallas);

const page = await browser.newPage();
informe.vigilar(page);
await page.goto(urlDe(ANIMACIONES, 'animacion-j.html'), { waitUntil: 'load' });
const pasos = await page.evaluate(() => {
	const contar = (hz, saltoMs = 0) => {
		let siguiente = null, hora = 1000, cuenta = 0;
		window.requestAnimationFrame = (fn) => { siguiente = fn; return 1; };
		new AnimationManager([{ update() { cuenta++; } }]).start();
		for (let i = 0; i < hz; i++) siguiente(hora += 1000 / hz);
		if (saltoMs) { cuenta = 0; siguiente(hora += saltoMs); }
		return cuenta;
	};
	return { 30: contar(30), 60: contar(60), 120: contar(120), 144: contar(144), salto: contar(60, 60000) };
});
await browser.close();

for (const hz of [30, 60, 120, 144]) {
	if (Math.abs(pasos[hz] - 60) > 2) informe.falla(`a ${hz} Hz, un segundo son ${pasos[hz]} pasos de física en vez de 60`);
}
if (pasos.salto > 5) informe.falla(`tras un minuto oculta, ${pasos.salto} pasos de golpe`);

informe.terminar('se adaptan a quien mira', `${paginas.length} quietas con «reducir movimiento», ${PANTALLAS.length} pantallas y 30-144 Hz`);
