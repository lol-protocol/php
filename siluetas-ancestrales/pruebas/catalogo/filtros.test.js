import { test } from 'node:test';
import assert from 'node:assert/strict';
import { buscarAtuendos, renderizar, tintesDelAnio } from '../../src/index.js';

test('un filtro mal escrito de buscarAtuendos es un error, no una lista vacía ni un TypeError', () => {
  for (const [filtro, mensaje] of [
    [{ sexo: 'x' }, /Sexo no válido/], [{ region: 'nada' }, /Región no válida/], [{ regiones: 'roma' }, /regiones debe ser una lista/],
    [{ prefijos: 'ab' }, /prefijos debe ser una lista/], [{ epoca: 1900 }, /epoca debe ser \[desde, hasta\]/], [{ anio: '1900' }, /Año no válido/],
    [{ edad: 'x' }, /Edad no válida/], [{ clase: 'x' }, /Clase no válida/],
  ]) assert.throws(() => buscarAtuendos(filtro), mensaje, JSON.stringify(filtro));
});

test('un filtro con null no filtra', () => {
  assert.equal(buscarAtuendos({ anio: null, region: null, epoca: null, sexo: null }).length, buscarAtuendos().length);
});

test('renderizar y tintesDelAnio dicen qué les falta', () => {
  assert.throws(() => renderizar(null), /necesita la persona/);
  assert.throws(() => tintesDelAnio('indigo'), /necesita una lista de ids/);
});
