// Rellena las listas desplegables con el catálogo.
(() => {
	const G = window.Galeria;
	const { $, S } = G;
	const opcion = (valor, texto, elegida) => `<option value="${valor}"${elegida ? ' selected' : ''}>${texto}</option>`;
	const opciones = (lista, valor, texto, elegido) => lista.map((x) => opcion(valor(x), texto(x), valor(x) === elegido)).join('');
	const porId = (lista, texto = (x) => x.nombre, elegido = undefined) => opciones(lista, (x) => x.id, texto, elegido);
	/** Un <optgroup> por cada valor de `campo`, con las opciones que pinta `pintar`. */
	const enGrupos = (lista, campo, pintar) => {
		const grupos = {};
		for (const x of lista) (grupos[x[campo]] ||= []).push(x);
		return Object.entries(grupos).map(([g, l]) => `<optgroup label="${g}">${pintar(l)}</optgroup>`).join('');
	};

	$('region').innerHTML = opcion('', 'Todas') + opciones(Object.entries(S.REGIONES), ([k]) => k, ([, v]) => v);
	const etnias = enGrupos(S.ETNIAS, 'grupo', (l) => porId(l, (e) => e.nombre + (e.confianza === 'baja' ? ' (genérico)' : '')));
	$('etnia').innerHTML = opcion('', 'Ninguna (según el atuendo)') + etnias;
	$('etnia2').innerHTML = opcion('', 'Nadie') + etnias;
	$('piel').innerHTML += opciones(S.PIELES, (p) => p.hex, (p) => p.nombre);

	const atuendosDe = () => S.ATUENDOS.filter((a) => (!$('region').value || a.region === $('region').value) && a.sexo === $('sexo').value);
	function llenarAtuendos() {
		const lista = atuendosDe();
		const previo = $('atuendo').value;
		$('atuendo').innerHTML = opcion('', 'Cualquiera de la región') + porId(lista, (a) => `${a.nombre} (${S.textoDeAnio(a.epoca[0])} a ${S.textoDeAnio(a.epoca[1])})`);
		if (lista.some((a) => a.id === previo)) $('atuendo').value = previo;
	}

	// Vestuario a medida: un selector por ranura
	const RANURAS = [['torso', 'Torso (camisa, vestido, blusa…)'], ['inferior', 'Pantalón o falda'], ['sobre', 'Chaqueta, abrigo o chaleco'], ['capa', 'Capa, manto o poncho'], ['faja', 'Faja o cinturón'], ['cuello', 'Cuello y collares'], ['calzado', 'Calzado'], ['accesorio', 'Accesorios']];
	const predeterminadas = { torso: 'camisa-blanca', inferior: 'pantalon-vestir', calzado: 'zapatos-vestir' };
	const deRanura = (r) => S.PRENDAS.filter((p) => p.ranura === r).sort((a, b) => a.nombre.localeCompare(b.nombre, 'es'));
	$('selectores-medida').innerHTML = RANURAS.map(([r, nombre]) => `<label for="med-${r}">${nombre}</label><select id="med-${r}">${opcion('', 'Ninguna')}${porId(deRanura(r), undefined, predeterminadas[r])}</select>`).join('');
	for (const [id, tabla] of [['peinado', S.PEINADOS], ['tocado', S.TOCADOS], ['barba', S.BARBAS]]) $(id).innerHTML += opciones(Object.keys(tabla), (x) => x, (x) => x);
	$('prenda-catalogo').innerHTML = enGrupos(S.PRENDAS, 'ranura', (l) => porId(l));
	$('prenda-catalogo').value = 'pantalon-vaquero';

	G.llenarAtuendos = llenarAtuendos;
	G.RANURAS = RANURAS;
})();
