// Las opciones de la biblioteca que salen de los campos de la página.
(() => {
	const G = window.Galeria;
	const { $ } = G;
	function opciones(extra = {}) {
		const o = { semilla: G.semilla, saludo: $('saludo').value, contorno: $('contorno').value, sexo: $('sexo').value, edad: $('edad').value === '' ? 30 : Number($('edad').value), corpulencia: $('corpulencia').value, postura: $('postura').value,
			detalle: $('detalle').value, rasgos: $('rasgos').checked, fondo: $('fondo').value, vista: $('vista').value, ...extra };
		if ($('pose').value !== 'casual') o.pose = $('pose').value;
		const gesto = {};
		if ($('estilo-saludo').value && $('pose').value === 'casual') gesto.saludoEstilo = $('estilo-saludo').value;
		if ($('brazo-libre').value && $('pose').value === 'casual') gesto.brazoLibre = $('brazo-libre').value;
		if ($('manos').value && $('pose').value === 'casual') { gesto.manos = $('manos').value; o.saludo = 'ninguno'; }
		if (Object.keys(gesto).length) o.pose = gesto;
		if ($('piel').value) o.piel = $('piel').value;
		if (G.anio() !== undefined) o.anio = G.anio();
		if ($('etnia').value) o.etnia = $('etnia2').value && $('etnia2').value !== $('etnia').value ? [$('etnia').value, $('etnia2').value] : $('etnia').value;
		if ($('peinado').value) o.peinado = $('peinado').value;
		if ($('tocado').value) o.tocado = $('tocado').value;
		if ($('barba').value) o.barba = $('barba').value;
		if ($('modo').value === 'medida') {
			o.vestir = [...document.querySelectorAll('#selectores-medida select')].map((x) => x.value).filter(Boolean);
			if ($('region').value) o.region = $('region').value;
		} else if ($('modo').value === 'nueva') { o.ropaNueva = true; o.estilo = $('estilo').value; if ($('esquema').value) o.esquema = $('esquema').value; }
		else { if ($('atuendo').value) o.atuendo = $('atuendo').value; else if ($('region').value) o.region = $('region').value; }
		return o;
	}

	G.opciones = opciones;
})();
