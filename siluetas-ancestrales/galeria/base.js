// Lo que comparten los scripts de galeria.html. Son scripts clásicos y no módulos ES para que la página abra desde el disco;
// cada uno cuelga lo suyo de `window.Galeria` y `inicio.js`, el último, pone todo en marcha.
window.Galeria = {
	S: window.SiluetasAncestrales,
	$: (id) => document.getElementById(id),
	/** La semilla de la figura que se ve. */
	semilla: 1,
	/** El SVG de la figura que se ve ('' si no se pudo dibujar), para descargarlo. */
	ultimo: '',
};
