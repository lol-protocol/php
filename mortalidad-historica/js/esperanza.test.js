'use strict';
/* Pruebas de la esperanza de vida y de las series de Londres e Inglaterra, contra datos/vectores.json. Uso, desde la carpeta del proyecto: node --test 'js/*.test.js' */
const test = require('node:test');
const { assert, m, vectores, casi } = require('./apoyo.js');

test('esperanza de vida y supervivencia, con los «no hay dato»', () => {
  assert.ok(vectores.esperanza.length > 900);
  let conDato = 0;
  for (const [codigo, anio, edad, sexo, esperanza, supervivencia, banda] of vectores.esperanza) {
    casi(esperanza, m.esperanzaRestante(codigo, anio, edad, sexo), `esperanza ${codigo} ${anio} ${edad} ${sexo}`);
    casi(supervivencia, m.supervivencia(codigo, anio, edad, sexo), `supervivencia ${codigo} ${anio} ${edad} ${sexo}`);
    const obtenida = m.bandaEsperanza(codigo, anio, edad, sexo);
    casi(banda === null ? null : banda[0], obtenida === null ? null : obtenida[0], `banda baja ${codigo} ${anio} ${edad} ${sexo}`);
    casi(banda === null ? null : banda[1], obtenida === null ? null : obtenida[1], `banda alta ${codigo} ${anio} ${edad} ${sexo}`);
    if (esperanza !== null) conDato++;
  }
  assert.ok(conDato > 200);
});

test('muertes en Londres y su exceso', () => {
  for (const [anio, totales, viruela, exceso] of vectores.londres) {
    const obtenido = m.muertesLondres(anio);
    assert.equal(obtenido === null ? null : obtenido.totales, totales, `totales ${anio}`);
    assert.equal(obtenido === null ? null : obtenido.viruela, viruela, `viruela ${anio}`);
    casi(exceso, m.excesoDeMuertesLondres(anio), `exceso ${anio}`);
  }
});

test('tasas de Inglaterra y años de mortalidad anormal', () => {
  for (const [anio, tasas, exceso] of vectores.inglaterra.puntos) {
    const obtenidas = m.tasasInglaterra(anio);
    assert.equal(obtenidas === null, tasas === null, `punto ${anio}`);
    if (tasas !== null) {
      casi(tasas.natalidad, obtenidas.natalidad, `natalidad ${anio}`);
      casi(tasas.mortalidad, obtenidas.mortalidad, `mortalidad ${anio}`);
    }
    casi(exceso, m.excesoDeMortalidadInglaterra(anio), `exceso ${anio}`);
  }
  for (const [clave, umbral] of [['anormales', 1.15], ['anormales_1_3', 1.3]]) {
    const esperados = vectores.inglaterra[clave];
    const obtenidos = m.aniosDeMortalidadAnormalInglaterra(umbral);
    assert.equal(obtenidos.length, esperados.length, clave);
    esperados.forEach((e, i) => {
      assert.equal(obtenidos[i].anio, e.anio, clave);
      casi(e.exceso, obtenidos[i].exceso, `${clave} ${e.anio}`);
    });
  }
});
