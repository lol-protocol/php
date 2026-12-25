// Rellena las listas desplegables con el catálogo.
(() => {
	const G = window.Galeria;
	const { $, S } = G;
	const regiones = S.REGIONES;
	$('region').innerHTML = '<option value="">Todas</option>' + Object.entries(regiones).map(([k, v]) => `<option value="${k}">${v}</option>`).join('');
	const grupos = {};
	for (const e of S.ETNIAS) (grupos[e.grupo] ||= []).push(e);
	const opcionesEtnia = '<option value="">Ninguna (según el atuendo)</option>' + Object.entries(grupos).map(([g, lista]) => `<optgroup label="${g}">${lista.map((e) => `<option value="${e.id}">${e.nombre}${e.confianza === 'baja' ? ' (genérico)' : ''}</option>`).join('')}</optgroup>`).join('');
	$('etnia').innerHTML = opcionesEtnia; $('etnia2').innerHTML = opcionesEtnia.replace('Ninguna (según el atuendo)', 'Nadie');
	$('piel').innerHTML += S.PIELES.map((p) => `<option value="${p.hex}">${p.nombre}</option>`).join('');

	const atuendosDe = () => S.ATUENDOS.filter((a) => (!$('region').value || a.region === $('region').value) && a.sexo === $('sexo').value);
	function llenarAtuendos() {
		const lista = atuendosDe();
		const previo = $('atuendo').value;
		$('atuendo').innerHTML = '<option value="">Cualquiera de la región</option>' + lista.map((a) => `<option value="${a.id}">${a.nombre} (${S.textoDeAnio(a.epoca[0])} a ${S.textoDeAnio(a.epoca[1])})</option>`).join('');
		if (lista.some((a) => a.id === previo)) $('atuendo').value = previo;
	}

	// Vestuario a medida: un selector por ranura
	const RANURAS = [['torso', 'Torso (camisa, vestido, blusa…)'], ['inferior', 'Pantalón o falda'], ['sobre', 'Chaqueta, abrigo o chaleco'], ['capa', 'Capa, manto o poncho'], ['faja', 'Faja o cinturón'], ['cuello', 'Cuello y collares'], ['calzado', 'Calzado'], ['accesorio', 'Accesorios']];
	const predeterminadas = { torso: 'camisa-blanca', inferior: 'pantalon-vestir', calzado: 'zapatos-vestir' };
	$('selectores-medida').innerHTML = RANURAS.map(([r, nombre]) => `<label for="med-${r}">${nombre}</label><select id="med-${r}"><option value="">Ninguna</option>${S.PRENDAS.filter((p) => p.ranura === r).sort((a, b) => a.nombre.localeCompare(b.nombre, 'es')).map((p) => `<option value="${p.id}"${predeterminadas[r] === p.id ? ' selected' : ''}>${p.nombre}</option>`).join('')}</select>`).join('');
	$('peinado').innerHTML += Object.keys(S.PEINADOS).map((x) => `<option value="${x}">${x}</option>`).join('');
	$('tocado').innerHTML += Object.keys(S.TOCADOS).map((x) => `<option value="${x}">${x}</option>`).join('');
	$('barba').innerHTML += Object.keys(S.BARBAS).map((x) => `<option value="${x}">${x}</option>`).join('');
	const porRanura = {};
	for (const p of S.PRENDAS) (porRanura[p.ranura] ||= []).push(p);
	$('prenda-catalogo').innerHTML = Object.entries(porRanura).map(([r, l]) => `<optgroup label="${r}">${l.map((p) => `<option value="${p.id}">${p.nombre}</option>`).join('')}</optgroup>`).join('');
	$('prenda-catalogo').value = 'pantalon-vaquero';

	G.llenarAtuendos = llenarAtuendos;
	G.RANURAS = RANURAS;
})();
