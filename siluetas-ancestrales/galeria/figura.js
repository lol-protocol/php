// Dibuja la persona, su descripción, sus colores y las variantes.
(() => {
	const G = window.Galeria;
	const { $, S } = G;
	// Un valor que no vale (edad 150, año fuera de rango) se dice en pantalla en vez de dejar la figura anterior sin explicación.
	function dibujar() {
		try { pintar(); } catch (e) { $('info').textContent = `No se pudo dibujar: ${e.message}`; $('escena').innerHTML = ''; $('mosaico').innerHTML = ''; $('estimaciones').innerHTML = ''; $('paleta').innerHTML = ''; $('colores-persona').innerHTML = ''; G.ultimo = ''; }
	}
	function pintar() {
		$('semilla').textContent = G.semilla;
		const persona = $('modo').value === 'nueva' ? S.generarPersonaConRopaNueva(G.opciones()) : S.generarPersona(G.opciones());
		G.ultimo = S.renderizar(persona, { detalle: $('detalle').value, fondo: $('fondo').value, contorno: $('contorno').value });
		$('escena').innerHTML = G.ultimo;
		$('info').textContent = persona.descripcion;
		const lista = $('estimaciones'); lista.innerHTML = '';
		const extra = [`Confianza de la representación: ${persona.confianza}${persona.confianza === 'baja' ? ' (imagen genérica o muy simplificada: conviene revisarla con fuentes del propio pueblo)' : ''}.`, ...(persona.notas || []).map((n) => 'Nota: ' + n)];
		for (const t of [...(persona.estimaciones || []), ...(persona.avisos || []).map((a) => 'Aviso: ' + a), ...extra]) { const li = document.createElement('li'); li.textContent = t; lista.appendChild(li); }
		const nombres = persona.nombresPaleta;
		$('paleta').innerHTML = ['A', 'B', 'C', 'D'].filter((l) => persona.paleta[l]).map((l) => `<span><i style="background:${persona.paleta[l]}"></i>${nombres ? nombres[l] ?? '' : persona.paleta[l]}</span>`).join('');
		const cp = $('colores-persona'); cp.innerHTML = '';
		for (const c of persona.coloresPrendas || []) {
			const d = document.createElement('div'); d.className = 'p';
			const t = document.createElement('strong'); t.textContent = c.nombre; d.appendChild(t); d.appendChild(document.createElement('br'));
			for (const [rol, x] of Object.entries(c.roles)) {
				const sp = document.createElement('span'); sp.className = 'chip';
				const sw = S.TINTES_POR_ID[x.id]; const i = document.createElement('i'); i.style.background = sw ? sw.hex : '#ccc';
				sp.appendChild(i); sp.appendChild(document.createTextNode(`${rol}: ${x.nombre}${x.pct == null ? '' : ' (' + x.pct + ' %)'}`)); d.appendChild(sp);
			}
			cp.appendChild(d);
		}
		const mos = $('mosaico'); mos.innerHTML = '';
		for (let i = 1; i <= 12; i++) {
			const b = document.createElement('button'); b.type = 'button'; b.setAttribute('aria-label', `Usar la variante ${i} (semilla ${G.semilla * 100 + i})`);
			const o = G.opciones({ semilla: G.semilla * 100 + i, detalle: 'medio', fondo: 'ninguno' });
			b.innerHTML = S.generarSVG(o);
			b.addEventListener('click', () => { G.semilla = G.semilla * 100 + i; dibujar(); });
			mos.appendChild(b);
		}
	}

	G.dibujar = dibujar;
})();
