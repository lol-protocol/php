// Las barras del catálogo de colores de una prenda.
(() => {
	const G = window.Galeria;
	const { $, S } = G;
	function barras() {
		const anio = $('anio').value === '' ? undefined : Number($('anio').value);
		const d = S.distribucionColor($('prenda-catalogo').value, $('rol-catalogo').value, { anio });
		const cont = $('barras'); cont.innerHTML = '';
		$('nota-catalogo').textContent = d.length ? (d[0].origen.startsWith('perfil') ? 'Colores propios de la prenda (' + d[0].origen + ').' : 'Esta prenda toma el color de la paleta del atuendo: el porcentaje sale del reparto entre los atuendos que la llevan.') + (anio === undefined ? '' : ' Solo tintes que existían en ' + anio + '.') : 'Esta prenda no usa ese papel de color.';
		for (const x of d) {
			const f = document.createElement('div'); f.className = 'barra';
			const n = document.createElement('span'); n.textContent = x.nombre;
			const w = document.createElement('div'); const b = document.createElement('b'); b.style.width = Math.max(2, x.pct) + '%'; b.style.background = x.hex; w.appendChild(b);
			const pc = document.createElement('span'); pc.textContent = x.pct.toFixed(1) + ' %';
			f.append(n, w, pc); cont.appendChild(f);
		}
	}

	G.barras = barras;
})();
