// Entradas mal escritas o hostiles: dan un error claro o un aviso, y nunca un SVG con código ajeno.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { PLANTILLAS } from '../../src/ropa/plantillas/index.js';
import { PRENDAS, buscarAtuendos, generarFamilia, generarHoja, generarPaleta, generarPersona, generarPersonaConRopaNueva, generarRopaNueva, generarSVG, renderizar } from '../../src/index.js';

const _MALO = '#"/><script>alert(1)</script>';
const _persona = generarPersona({ semilla: 2, atuendo: 'huaso' });
const _prenda = (colores, params = {}) => ({ id: 'x', nombre: 'x', ranura: 'torso', plantilla: 'tunica', params, colores });

test('un color que no es #rrggbb no llega al SVG', () => {
	const casos = [
		{ piel: _MALO },
		{ cabello: { ..._persona.cabello, color: _MALO } },
		{ barba: { estilo: 'candado', color: _MALO } },
		{ tocado: { id: 'velo', colores: { principal: _MALO } } },
		{ prendas: [_prenda({ principal: '#112233', secundario: _MALO }, { patron: 'rayas' })] },
	];
	for (const cambio of casos) {
		for (const detalle of ['minimo', 'medio', 'alto']) {
			assert.throws(() => renderizar({ ..._persona, ...cambio }, { detalle }), /no válido: .*Debe ser #rrggbb/, Object.keys(cambio)[0]);
		}
	}
});

test('una prenda o un tocado sin colores dice qué falta', () => {
	const con = (cambio) => () => renderizar({ ..._persona, ...cambio });
	assert.throws(con({ prendas: [_prenda(undefined)] }), /falta «colores»/);
	assert.throws(con({ prendas: [_prenda({})] }), /falta el color «principal»/);
	assert.throws(con({ prendas: [null] }), /La prenda 1 debe ser un objeto/);
	assert.throws(con({ prendas: undefined }), /no trae «prendas»/);
	assert.throws(con({ tocado: { id: 'velo' } }), /Tocado «velo»: falta «colores»/);
});

test('con solo el color principal, toda plantilla se dibuja o dice qué colores faltan', () => {
	const params = { patron: 'rayas' };
	for (const { plantilla, params: propios } of [...Object.keys(PLANTILLAS).map((plantilla) => ({ plantilla, params: {} })), { plantilla: 'tunica', params }, ...PRENDAS]) {
		const prendas = [{ ..._prenda({ principal: '#336699' }, propios), plantilla }];
		try { assert.doesNotMatch(renderizar({ ..._persona, prendas }), /NaN|undefined/, plantilla); } catch (e) {
			assert.match(e.message, /en «colores» falta secundario, ribete, detalle\./, plantilla);
		}
	}
	assert.throws(() => renderizar({ ..._persona, tocado: { id: 'trarilonko', colores: { principal: '#336699' } } }), /Tocado «trarilonko»: .*falta secundario/);
});

test('una paleta parcial se completa y una letra que no existe es un error', () => {
	const { paleta } = generarPersona({ semilla: 1, atuendo: 'huaso', paleta: { B: '#112233' } });
	assert.equal(paleta.B, '#112233');
	for (const letra of ['A', 'C', 'D']) assert.match(paleta[letra], /^#[0-9a-f]{6}$/i, letra);
	assert.match(generarSVG({ semilla: 1, paleta: {} }), /^<svg/);
	assert.equal(generarRopaNueva({ paleta: { A: '#112233' } }).paleta.A, '#112233');
	assert.match(generarSVG({ ropaNueva: true, paleta: { A: '#112233' } }), /^<svg/);
	for (const letra of ['Z', 'AB']) assert.throws(() => generarPersona({ paleta: { [letra]: '#112233' } }), /Letra de paleta no válida/);
});

test('la familia y la hoja visten ropa nueva si se pide', () => {
	const familia = generarFamilia({ generaciones: 2, estilo: 'festivo' });
	assert.match(familia.personas[0].persona.titulo, /^Ropa nueva \(festivo\)/);
	assert.doesNotMatch(familia.personas[1].persona.titulo, /^Ropa nueva/); // las demás opciones son solo de la persona
	const hoja = generarHoja({ personas: 2, agrupar: 'region', comun: { ropaNueva: true } });
	for (const { persona } of hoja.personas) assert.match(persona.titulo, /^Ropa nueva/);
	assert.deepEqual(hoja.grupos.map((g) => g.titulo), ['Vestuario a medida']);
	assert.doesNotMatch(hoja.svg, /NaN|undefined|null/);
});

test('con ropa nueva se avisa de lo que no se usa', () => {
	const { avisos } = generarPersonaConRopaNueva({ vestir: ['polo'], calzado: 'botas-cuero' });
	assert.ok(avisos.includes('Con ropa nueva no se usa: vestir y calzado.'), avisos.join(' '));
	assert.ok(!generarPersonaConRopaNueva({}).avisos.some((a) => a.startsWith('Con ropa nueva')));
});

test('una opción de la hoja mal escrita es un error con sugerencia', () => {
	assert.throws(() => generarHoja({ colunmas: 2 }), /Opción desconocida: «colunmas» \(¿quisiste decir «columnas»\?\)/);
});

test('un número de la pose que no lo es dice cuál', () => {
	assert.throws(() => generarSVG({ pose: { cabeza: 'x' } }), /pose\.cabeza no válid[oa]/);
	assert.throws(() => generarSVG({ pose: { saludo: { codo: NaN } } }), /pose\.saludo\.codo no válido: NaN/);
	assert.throws(() => generarSVG({ pose: { angulos: { 1: 'a' } } }), /pose\.angulos\.1/);
	assert.throws(() => generarSVG({ postura: Infinity }), /Postura no válida: Infinity/);
	assert.match(generarSVG({ pose: { cabeza: 5, codos: { 1: 10 } }, postura: 12 }), /^<svg/);
});

test('unas opciones que no son un objeto dan el mismo error en todas las entradas', () => {
	for (const entrada of [buscarAtuendos, generarFamilia, generarHoja, generarPaleta, generarPersona, generarSVG]) {
		assert.throws(() => entrada(null), /Las opciones deben ser un objeto/, entrada.name);
	}
});

test('`prendas` y `etnia` mal formadas se rechazan en lugar de reventar o ignorarse', () => {
	for (const prendas of [5, 'camisa', {}]) assert.throws(() => generarPersona({ prendas }), /`prendas` debe ser una lista/);
	assert.throws(() => generarPersona({ prendas: [null] }), /La prenda 1 debe ser un objeto/);
	for (const etnia of [5, true]) assert.throws(() => generarPersona({ etnia }), /Etnia no válida/);
});

test('NaN e Infinity se citan tal cual, no como «null»', () => {
	assert.throws(() => generarPersona({ edad: NaN }), /Edad no válida: NaN\./);
	assert.throws(() => generarFamilia({ anio: Infinity }), /Año no válido: Infinity\./);
});
