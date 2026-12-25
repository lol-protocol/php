// Conecta los campos con el dibujo y muestra la primera figura.
(() => {
	const G = window.Galeria;
	const { $, barras, dibujar, llenarAtuendos } = G;
	for (const id of ['peinado', 'tocado', 'barba', 'etnia', 'etnia2', 'anio', 'saludo', 'estilo-saludo', 'vista', 'pose', 'manos', 'brazo-libre', 'contorno', 'modo', 'estilo', 'esquema', 'atuendo', 'edad', 'corpulencia', 'postura', 'piel', 'detalle', 'rasgos', 'fondo']) $(id).addEventListener('change', dibujar);
	$('modo').addEventListener('change', () => { $('grupo-catalogo').hidden = $('modo').value !== 'catalogo'; $('grupo-nueva').hidden = $('modo').value !== 'nueva'; $('grupo-medida').hidden = $('modo').value !== 'medida'; });
	$('region').addEventListener('change', () => { llenarAtuendos(); dibujar(); });
	$('sexo').addEventListener('change', () => { llenarAtuendos(); dibujar(); });
	$('otra').addEventListener('click', () => { G.semilla = Math.floor(Math.random() * 90000) + 2; dibujar(); });
	$('descargar').addEventListener('click', G.descargarSvg);
	$('descargar-png').addEventListener('click', G.descargarPng);
	for (const [r] of G.RANURAS) $(`med-${r}`).addEventListener('change', dibujar);
	for (const id of ['prenda-catalogo', 'rol-catalogo', 'anio']) $(id).addEventListener('change', barras);
	llenarAtuendos();
	dibujar();
	barras();
})();
