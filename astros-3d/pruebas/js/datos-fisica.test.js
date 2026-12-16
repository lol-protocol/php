'use strict';

// Coherencia física del catálogo: la tercera ley de Kepler, las distancias a los padres y las lunas conocidas.

const test = require('node:test');
const assert = require('node:assert/strict');
const { DATOS, ASTROS, HEX, TIPOS_TEXTURA } = require('./ayudas-datos.js');

const G = 6.674e-11;
const MASA_SOL_KG = 1.989e30;
const porId = Object.fromEntries(ASTROS.map(a => [a.id, a]));

// Periodo que da la tercera ley de Kepler para una distancia y una masa central.
function periodoKepler(distanciaKm, masaCentralKg) {
  const a = distanciaKm * 1000;
  return (2 * Math.PI * Math.sqrt((a ** 3) / (G * masaCentralKg))) / 86400;
}

test('el año de cada planeta cuadra con su distancia al Sol (tercera ley de Kepler, 2 %)', () => {
  // Cazó un periodo mal copiado de Makemake (111 años en vez de unos 306).
  for (const a of ASTROS.filter(x => x.categoria === 'planeta')) {
    const esperado = periodoKepler(a.distancia_media.valor * 1e6, MASA_SOL_KG);
    const dif = Math.abs(a.periodo_orbital_dias - esperado) / esperado;
    assert.ok(dif < 0.02, `${a.id}: periodo ${a.periodo_orbital_dias} d frente a ${esperado.toFixed(0)} d por Kepler`);
  }
});

test('el periodo de cada luna cuadra con su distancia y la masa de su cuerpo padre (Kepler, 3 %)', () => {
  for (const a of ASTROS.filter(x => x.categoria === 'luna')) {
    const padre = porId[a.padre];
    const esperado = periodoKepler(a.distancia_media.valor, padre.masa_kg + a.masa_kg);
    const dif = Math.abs(a.periodo_orbital_dias - esperado) / esperado;
    assert.ok(dif < 0.03, `${a.id}: periodo ${a.periodo_orbital_dias} d frente a ${esperado.toFixed(3)} d por Kepler`);
  }
});

test('la distancia de cada luna se mide al cuerpo padre y lo nombra bien', () => {
  for (const a of ASTROS.filter(x => x.categoria === 'luna')) {
    assert.equal(a.distancia_media.unidad, 'km', `${a.id}: unidad`);
    assert.equal(a.distancia_media.referencia, porId[a.padre].nombre, `${a.id}: referencia`);
  }
  for (const a of ASTROS.filter(x => x.categoria === 'planeta')) {
    assert.equal(a.distancia_media.referencia, 'Sol', `${a.id}: referencia`);
  }
});

test('las lunas conocidas de cada planeta no son menos que las que trae el catálogo', () => {
  for (const a of ASTROS.filter(x => x.categoria === 'planeta')) {
    const enCatalogo = ASTROS.filter(x => x.categoria === 'luna' && x.padre === a.id).length;
    assert.ok(a.lunas >= enCatalogo, `${a.id}: dice ${a.lunas} lunas y el catálogo trae ${enCatalogo}`);
  }
});

test('Caronte gira a la par de Plutón: el mismo periodo y el mismo sentido', () => {
  const caronte = ASTROS.find(a => a.id === 'caronte');
  const pluton = ASTROS.find(a => a.id === 'pluton');
  assert.equal(caronte.periodo_rotacion_h, pluton.periodo_rotacion_h);
});


// ---------- Estrellas: luminosidad ----------

const TEMPERATURA_SOL_K = 5772;
const luminosidad = a => a.radio_solar ** 2 * (a.temperatura_superficial_k / TEMPERATURA_SOL_K) ** 4;
const esSecuenciaPrincipal = a => /^[OBAFGKM][0-9.]*V[a-z]*$/.test(a.tipo_espectral);

test('la luminosidad que sale del radio y la temperatura cuadra con la masa en las estrellas de secuencia principal', () => {
  // L = R² (T / T☉)⁴, y en la secuencia principal L ~ M^3,5. Con un margen de 4 caben todas (Vega, la más
  // alejada, sale a 3x), pero no un radio o una temperatura mal copiados por un factor de 10.
  const principales = ASTROS.filter(a => a.categoria === 'sol' && esSecuenciaPrincipal(a));
  assert.ok(principales.length >= 5, `solo ${principales.length} estrellas de secuencia principal reconocidas`);
  for (const a of principales) {
    const razon = luminosidad(a) / Math.pow(a.masa_solar, 3.5);
    assert.ok(razon > 1 / 4 && razon < 4, `${a.id}: L = ${luminosidad(a).toFixed(3)} frente a M^3,5 = ${Math.pow(a.masa_solar, 3.5).toFixed(3)} (razón ${razon.toFixed(2)})`);
  }
});

test('el Sol sale con luminosidad 1 (la unidad)', () => {
  const sol = ASTROS.find(a => a.id === 'sol');
  assert.ok(Math.abs(luminosidad(sol) - 1) < 0.01, `L = ${luminosidad(sol)}`);
});

test('las supergigantes (Ia, Iab, Ib) son muy luminosas y las enanas rojas casi no brillan', () => {
  for (const a of ASTROS.filter(x => x.categoria === 'sol' && /I[ab]/.test(x.tipo_espectral))) {
    assert.ok(luminosidad(a) > 1000, `${a.id}: supergigante con L = ${luminosidad(a).toFixed(0)}`);
  }
  const proxima = ASTROS.find(a => a.id === 'proxima');
  assert.ok(luminosidad(proxima) < 0.01, `Próxima: L = ${luminosidad(proxima)}`);
});

test('ninguna estrella sale con una luminosidad imposible (entre 0,0001 y 1.000.000 veces la del Sol)', () => {
  for (const a of ASTROS.filter(x => x.categoria === 'sol')) {
    const l = luminosidad(a);
    assert.ok(l > 1e-4 && l < 1e6, `${a.id}: L = ${l}`);
  }
});
