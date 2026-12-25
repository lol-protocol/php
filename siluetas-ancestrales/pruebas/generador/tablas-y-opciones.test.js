// Ids heredados de Object, opciones mal escritas y lo que la biblioteca devuelve sin poder alterar el catálogo.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { POSE_FIRME, PRENDAS, ATUENDOS, buscarAtuendos, distribucionColor, generarFamilia, generarHoja, generarPaleta, generarPersona, generarPersonaConRopaNueva, generarRopaNueva, generarSVG, renderizar } from '../../src/index.js';

test('un id heredado de Object es un id desconocido, con un error claro', () => {
	const persona = generarPersona({ semilla: 1 });
	for (const id of ['constructor', 'toString', '__proto__']) {
		assert.throws(() => generarPersona({ atuendo: id }), /Atuendo desconocido/, id);
		assert.throws(() => generarPersona({ vestir: [id] }), /Prenda desconocida/, id);
		assert.throws(() => generarPersona({ etnia: id }), /Etnia desconocida/, id);
		assert.throws(() => distribucionColor(id), /Prenda desconocida/, id);
		assert.throws(() => renderizar({ ...persona, tocado: { id, colores: { principal: '#000000' } } }), /Tocado desconocido/, id);
		assert.throws(() => renderizar({ ...persona, prendas: [{ plantilla: id, colores: { principal: '#000000' } }] }), /Plantilla desconocida/, id);
	}
});

test('el fondo y la semilla se comprueban', () => {
	assert.throws(() => generarSVG({ fondo: 'rojo' }), /Fondo no válido/);
	assert.match(generarSVG({ fondo: '#ff0000' }), /fill="#ff0000"/);
	assert.doesNotThrow(() => generarSVG({ fondo: 'ninguno' }));
	for (const semilla of [{}, NaN, null]) assert.throws(() => generarFamilia({ generaciones: 1, semilla }), /Semilla no válida/);
	assert.throws(() => generarHoja({ personas: 1, semilla: {} }), /Semilla no válida/);
});

test('una opción mal escrita es un error también fuera de generarPersona', () => {
	assert.throws(() => renderizar(generarPersona(), { detale: 'alto' }), /«detalle»/);
	assert.throws(() => generarPaleta({ esquemaa: 'triada' }), /«esquema»/);
	assert.throws(() => generarRopaNueva({ estillo: 'festivo' }), /«estilo»/);
	assert.throws(() => buscarAtuendos({ regio: 'andes' }), /«region»/);
});

test('cambiar lo que devuelve la biblioteca no cambia el catálogo', () => {
	const pose = JSON.stringify(POSE_FIRME), prendas = JSON.stringify(PRENDAS), atuendos = JSON.stringify(ATUENDOS);
	const persona = generarPersona({ semilla: 3, pose: 'firme' });
	persona.cuerpo.pose.cabeza = 99;
	if (persona.cuerpo.pose.saludo) persona.cuerpo.pose.saludo.codo = 99;
	persona.epoca[0] = -1;
	for (const p of persona.prendas) for (const v of Object.values(p.params)) if (v && typeof v === 'object') v.tipo = 'x';
	const colores = distribucionColor('camisa-blanca');
	const antes = colores[0].pct;
	colores[0].pct = 0;
	colores.length = 0;
	assert.equal(distribucionColor('camisa-blanca')[0].pct, antes);
	assert.equal(JSON.stringify(POSE_FIRME), pose);
	assert.equal(JSON.stringify(PRENDAS), prendas);
	assert.equal(JSON.stringify(ATUENDOS), atuendos);
});

test('con ropa nueva, vestir no deja avisos de prendas que no se dibujan', () => {
	const { avisos } = generarPersonaConRopaNueva({ vestir: ['polo', 'camisa-blanca'] });
	assert.ok(!avisos.some((a) => a.includes('superpuestas')), avisos.join(' '));
});
