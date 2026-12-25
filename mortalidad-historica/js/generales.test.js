'use strict';
/* Pruebas de los ejemplos del README, la normalización, los errores y las huellas. Uso, desde la carpeta del proyecto: node --test 'js/*.test.js' */
const test = require('node:test');
const { assert, Mortalidad, m, vectores, casi } = require('./apoyo.js');

test('los ejemplos del README', () => {
  casi(36.2, m.esperanzaRestante('SE', 1805), 'Suecia al nacer');
  casi(47.3, m.esperanzaRestante('SE', 1805, 5), 'Suecia a los 5');
  casi(0.687, m.supervivencia('SE', 1805), 'supervivencia a los 5');
  assert.deepEqual(m.muertesLondres(1665), { totales: 97306, viruela: 655 });
  assert.equal(m.causaModerna('Apoplejía', 'spa')[0].causa_id, 'ictus');
  assert.equal(m.epidemiasEn(1348, null, 'IT')[0].id, 'peste_negra');
  assert.deepEqual(m.epidemiasEn(1348, null, 'CL'), []);
});

test('cambiar un resultado de causaModerna no cambia la consulta siguiente', () => {
  const antes = m.causaModerna('tisis', 'spa');
  const recibido = m.causaModerna('tisis', 'spa');
  recibido[0].cie10.push('X');
  recibido[0].nombre = 'otro';
  recibido.length = 0;
  assert.deepEqual(m.causaModerna('tisis', 'spa'), antes);
  assert.equal(antes[0].causa_id, 'tuberculosis');
});

test('normalizar', () => {
  assert.equal(Mortalidad.normalizar('  Schlagfluß '), 'schlagfluss');
  assert.equal(Mortalidad.normalizar('CÓLERA   morbo'), 'colera morbo');
  assert.equal(Mortalidad.normalizar('اَلسُّلّ'), Mortalidad.normalizar('السل'));
  assert.equal(Mortalidad.normalizar('ΓΉΡΑΣ'), Mortalidad.normalizar('γήρας'));
});

test('errores y valores por omisión', () => {
  assert.throws(() => m.causaModerna('tisis', 'es'), RangeError);
  assert.throws(() => m.epidemiasEn(1900, 'Atlantida'), RangeError);
  assert.throws(() => m.epidemiasEn(1900, null, 'ZZ'), RangeError);
  assert.throws(() => m.esperanzaRestante('CL', 1900, 0, 'X'), RangeError);
  assert.equal(m.esperanzaRestante('XX', 1900), null);
  assert.equal(m.bandaEsperanza('XX', 1900), null);
  assert.notEqual(m.bandaEsperanza('SE', 1805, 15), null);
  casi(36.4, m.esperanzaRestante('GB', 1545), 'Reino Unido antes de 1800');
  assert.equal(m.esperanzaRestante('CL', 1900, 20), null);
  assert.notEqual(m.esperanzaRestante('CL', 1900, 15), null);  // la edad 15 está (modelada)
  assert.equal(m.supervivencia('CL', 1895), m.supervivencia('CL', 1895, 5, 'T'));
});

test('huella: la misma que la de Python para todos los casos de los vectores', () => {
  assert.ok(vectores.huellas.length > 20);
  for (const [termino, idioma, causa, confianza, esperada] of vectores.huellas) {
    assert.equal(Mortalidad.huella(termino, idioma, causa, confianza), esperada, `${termino} (${idioma})`);
  }
  // Cambia con cualquiera de los cuatro datos.
  const base = Mortalidad.huella('tisis', 'spa', 'tuberculosis', 'alta');
  for (const otra of [['Tisis', 'spa', 'tuberculosis', 'alta'], ['tisis', 'por', 'tuberculosis', 'alta'],
                      ['tisis', 'spa', 'viruela', 'alta'], ['tisis', 'spa', 'tuberculosis', 'media']]) {
    assert.notEqual(Mortalidad.huella(...otra), base);
  }
});

test('las listas que el port repite a mano son las de Python (idiomas, regiones, sexos y confianzas)', () => {
  const { constantes } = vectores;
  assert.deepEqual(Object.keys(constantes).sort(), ['confianzas', 'edad_maxima', 'edades_del_modelo', 'idiomas', 'regiones', 'sexos']);
  assert.deepEqual(Mortalidad.IDIOMAS, constantes.idiomas);
  assert.deepEqual(Mortalidad.REGIONES, constantes.regiones);
  assert.deepEqual(Mortalidad.SEXOS, constantes.sexos);
  const modulos = require('./mortalidad/registro.js');
  assert.deepEqual(modulos.modelo.EDADES, constantes.edades_del_modelo);
  assert.equal(modulos.modelo.EDAD_MAXIMA, constantes.edad_maxima);
  const orden = modulos.base.ORDEN_CONFIANZA;
  assert.deepEqual(Object.keys(orden).sort((a, b) => orden[a] - orden[b]), constantes.confianzas);
});
