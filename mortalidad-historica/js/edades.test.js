'use strict';
/* Pruebas de las edades de muerte y la supervivencia, contra datos/vectores.json. Uso, desde la carpeta del proyecto: node --test 'js/*.test.js' */
const test = require('node:test');
const { assert, m, vectores, casi } = require('./apoyo.js');

test('edades de muerte y supervivencia: los mismos resultados que Python', () => {
  assert.ok(vectores.plausibilidad.length > 100);
  let conDato = 0;
  for (const [codigo, anio, sexo, caso] of vectores.plausibilidad) {
    const donde = `${codigo} ${anio} ${sexo}`;
    for (const [edad, esperado] of caso.llegar) { casi(esperado, m.probabilidadDeLlegarA(codigo, anio, edad, sexo), `${donde} llegar a ${edad}`); if (esperado !== null) conDato++; }
    for (const [nacidos, edad, esperado] of caso.esperados) casi(esperado, m.supervivientesEsperados(codigo, anio, nacidos, edad, sexo), `${donde} esperados`);
    for (const [desde, edad, esperado] of caso.fraccion) casi(esperado, m.fraccionDeMuertesAntesDe(codigo, anio, edad, desde, sexo), `${donde} fracción ${desde}-${edad}`);
    for (const [desde, p, esperado] of caso.percentiles) casi(esperado, m.edadDeMuertePercentil(codigo, anio, p, desde, sexo), `${donde} percentil ${p} desde ${desde}`);
    for (const [desde, esperado] of caso.comunes) {
      const obtenido = m.edadesDeMuerteComunes(codigo, anio, desde, sexo);
      assert.equal(obtenido === null, esperado === null, `${donde} comunes desde ${desde}`);
      for (const clave of Object.keys(esperado || {})) casi(esperado[clave], obtenido[clave], `${donde} ${clave}`);
    }
  }
  assert.ok(conDato > 200);
  assert.throws(() => m.probabilidadDeLlegarA('SE', 1805, 120), RangeError);
  assert.throws(() => m.edadDeMuertePercentil('SE', 1805, 1), RangeError);
  assert.throws(() => m.supervivientesEsperados('SE', 1805, -1, 5), RangeError);
  assert.throws(() => m.fraccionDeMuertesAntesDe('SE', 1805, 10, 20), RangeError);
  assert.equal(m.probabilidadDeLlegarA('GB', 1545, 5), null);
});
