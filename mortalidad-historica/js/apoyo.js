'use strict';
/*
 * Lo que comparten las pruebas del port a JavaScript (js/*.test.js): las tablas leídas de datos/*.csv, las consultas
 * armadas con ellas, los vectores de datos/vectores.json (lo que responde consultas.py) y `casi`. No es una prueba:
 * `node --test 'js/*.test.js'` no la corre.
 */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const Mortalidad = require('./mortalidad.js');

const DATOS = path.join(__dirname, '..', 'datos');

// CSV de RFC 4180 lo bastante completo para estos archivos (comillas, comas y comillas dobles dentro de un campo).
function leerCsv(nombre) {
  const texto = fs.readFileSync(path.join(DATOS, nombre + '.csv'), 'utf8').replace(/\r\n/g, '\n');
  const filas = [];
  let fila = [];
  let campo = '';
  let entreComillas = false;
  for (let i = 0; i < texto.length; i++) {
    const c = texto[i];
    if (entreComillas) {
      if (c === '"' && texto[i + 1] === '"') { campo += '"'; i++; }
      else if (c === '"') entreComillas = false;
      else campo += c;
    } else if (c === '"') entreComillas = true;
    else if (c === ',') { fila.push(campo); campo = ''; }
    else if (c === '\n') { fila.push(campo); filas.push(fila); fila = []; campo = ''; }
    else campo += c;
  }
  if (campo !== '' || fila.length) { fila.push(campo); filas.push(fila); }
  return { columnas: filas[0], filas: filas.slice(1) };
}

const tablas = {};
for (const n of ['paises', 'causas_modernas', 'causas_historicas', 'epidemias', 'hitos_registro', 'londres_muertes', 'inglaterra_tasas', 'esperanza_vida', 'modelo_logcuadratico', 'revisiones']) {
  tablas[n] = leerCsv(n);
}
const m = Mortalidad.crear(tablas);
const vectores = JSON.parse(fs.readFileSync(path.join(DATOS, 'vectores.json'), 'utf8'));

const casi = (esperado, obtenido, donde) => {
  if (esperado === null || obtenido === null) assert.equal(obtenido, esperado, donde);
  else assert.ok(Math.abs(esperado - obtenido) < 1e-9, `${donde}: esperado ${esperado}, obtenido ${obtenido}`);
};

module.exports = { assert, Mortalidad, tablas, m, vectores, casi };
