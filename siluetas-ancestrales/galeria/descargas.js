// Descarga de la figura que se ve, como SVG o como PNG.
(() => {
	const G = window.Galeria;
	const { $ } = G;
	/** Baja `blob` como archivo `nombre`. */
	function bajar(blob, nombre) {
		const a = document.createElement('a');
		a.href = URL.createObjectURL(blob);
		a.download = nombre; a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 1000);
	}
	function descargarSvg() {
		if (G.ultimo) bajar(new Blob([G.ultimo], { type: 'image/svg+xml' }), `silueta-${G.semilla}.svg`);
	}
	// PNG: se dibuja el SVG en un lienzo al doble de su tamaño (con el fondo elegido; transparente si no hay fondo).
	function descargarPng() {
		const estado = $('estado-descarga');
		const [, ancho, alto] = G.ultimo.match(/viewBox="0 0 (\d+) (\d+)"/) || [];
		if (!ancho) { estado.textContent = 'No se pudo leer el tamaño de la figura.'; return; }
		const url = URL.createObjectURL(new Blob([G.ultimo], { type: 'image/svg+xml' }));
		const img = new Image();
		img.onload = () => {
			const lienzo = document.createElement('canvas'); lienzo.width = ancho * 2; lienzo.height = alto * 2;
			lienzo.getContext('2d').drawImage(img, 0, 0, lienzo.width, lienzo.height);
			URL.revokeObjectURL(url);
			lienzo.toBlob((png) => {
				if (!png) { estado.textContent = 'No se pudo crear el PNG.'; return; }
				bajar(png, `silueta-${G.semilla}.png`); estado.textContent = 'PNG descargado.';
			}, 'image/png');
		};
		img.onerror = () => { URL.revokeObjectURL(url); estado.textContent = 'No se pudo crear el PNG.'; };
		img.src = url;
	}

	G.descargarSvg = descargarSvg;
	G.descargarPng = descargarPng;
})();
