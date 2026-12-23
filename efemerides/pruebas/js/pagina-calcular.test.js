'use strict';

// La lógica de index.html (js/pagina.js) sin navegador, la salida: calcular y redactar título, filas, avisos de cúspide y Luna.

const test = require('node:test');
const assert = require('node:assert/strict');
const { E, P, base, con } = require('./ayudas-pagina.js');
const VISOR = require('../../../astros-3d/js/visor/enlaces.js');
const ASTROS = require('../../../astros-3d/datos/estatico/astros.json').astros;

test('calcular: una fila por astro, con signos, grado y longitud ya redactados', () => {
  const r = P.calcular(base);
  assert.equal(r.titulo, '27 de enero de 1987 d. C. (gregoriano)');
  assert.match(r.equivalente, /^Zodiaco tropical\. En el calendario juliano es el 14 de enero de 1987 d\. C\.$/);
  assert.deepEqual(r.filas.map((f) => f.id), E.CUERPOS);
  const sol = r.filas[0];
  assert.equal(sol.astro, 'Sol');
  assert.equal(sol.signos, '♒ Acuario');
  assert.match(sol.grado, /^\d{1,2},\d{2}°$/);
  assert.match(r.luna, /^Luna: .+, iluminada al \d+ %\. Sin hora/);
  assert.equal(r.estiloAntiguo, false);
});

test('calcular: cada fila enlaza a la ficha de su astro en astros-3d/, sin la fecha', () => {
  for (const f of P.calcular(base).filas) {
    assert.equal(f.enlace, '../astros-3d/index.html#' + f.id);
    assert.equal(VISOR.astroDelFragmento('#' + f.id, ASTROS), f.id, 'el visor no tiene ' + f.id);
  }
});

test('calcular: con hora, el título dice la hora y la Luna ya no dice «sin hora»', () => {
  const r = P.calcular(con({ hora: '14.5', zona: '-5' }));
  assert.match(r.titulo, /, a las 14,5 h$/);
  assert.doesNotMatch(r.luna, /Sin hora/);
  assert.ok(r.filas.every((f) => !f.signos.includes('→')));
});

test('calcular: sin hora, la Luna puede salir con dos signos unidos por una flecha', () => {
  let con2 = 0;
  for (let d = 1; d <= 28; d++) {
    const f = P.calcular(con({ anio: '2024', mes: '2', dia: String(d) })).filas.find((x) => x.id === 'luna');
    if (f.signos.includes('→')) con2++;
  }
  assert.ok(con2 >= 10, `con2=${con2}`);
});

test('calcular: sideral cambia el signo del Sol de un día cercano al equinoccio', () => {
  const tropical = P.calcular(con({ anio: '2024', mes: '4', dia: '1' })).filas[0].signos;
  const sideral = P.calcular(con({ anio: '2024', mes: '4', dia: '1', sistema: 'sideral' })).filas[0].signos;
  assert.equal(tropical, '♈ Aries');
  assert.equal(sideral, '♓ Piscis');
});

test('calcular: Mercurio el 4 de enero de 1970 sale con sus dos signos', () => {
  const m = P.calcular(con({ anio: '1970', mes: '1', dia: '4' })).filas.find((f) => f.id === 'mercurio');
  assert.equal(m.signos, '♑ Capricornio → ♒ Acuario');
});

test('calcular: un astro dudoso (a menos de su incertidumbre del límite) trae un aviso, y uno firme no', () => {
  // El Sol a 0,01° de Aries: el equinoccio de marzo de 2000 fue el día 20 hacia las 7:35 UT.
  const jd = E.diaJuliano(2000, 3, 20, 'gregoriano') + 7.55 / 24;
  const sol = E.posiciones(jd).cuerpos.sol;
  assert.ok(sol.dudoso, `el sol a ${sol.margen_grados}°`);
  const r = P.calcular(con({ anio: '2000', mes: '3', dia: '20', hora: '7.55' }));
  const f = r.filas[0];
  assert.match(f.aviso, /^Muy cerca del límite con (Piscis|Aries) \(a 0,0\d°; el cálculo tiene ±0,03°\): podría ser (Piscis|Aries)\.$/);
  // Un día cualquiera: nadie dudoso salvo por azar; la fila del Sol a mitad de Acuario no avisa.
  assert.equal(P.calcular(base).filas[0].aviso, '');
  // Si el vecino ya está entre los signos posibles del día, no hace falta el aviso: el 1 de octubre de 1990 Venus
  // cambia de Virgo a Libra (a 0,006° del límite al mediodía, dudoso) y la fila ya muestra los dos signos.
  const dia = P.calcular(con({ anio: '1990', mes: '10', dia: '1' }));
  assert.equal(dia.resultado.cuerpos.venus.dudoso, true);
  const venus = dia.filas.find((x) => x.id === 'venus');
  assert.equal(venus.signos, '♍ Virgo → ♎ Libra');
  assert.equal(venus.aviso, '');
});

test('calcular: estilo antiguo cambia la fecha calculada y lo dice; sin la casilla advierte de la doble fecha', () => {
  const v = con({ calendario: 'juliano', anio: '1731', mes: '2', dia: '1' });
  const sin = P.calcular(v);
  assert.equal(sin.estiloAntiguo, false);
  assert.equal(sin.dobleFecha, '1731/32');
  assert.match(sin.equivalente, /doble fecha \(1731\/32\)/);
  assert.match(sin.equivalente, /marca «El año empezaba el 25 de marzo»/);
  const con1 = P.calcular({ ...v, estiloAntiguo: true });
  assert.equal(con1.estiloAntiguo, true);
  assert.match(con1.titulo, /\(juliano, estilo antiguo\)$/);
  assert.match(con1.equivalente, /se calculó para el 1 de febrero de 1732 d\. C\./);
  assert.doesNotMatch(con1.equivalente, /marca «/);
  assert.equal(con1.resultado.fecha_calculada.anio, 1732);
  assert.notEqual(con1.resultado.jd, sin.resultado.jd);
  // La casilla se ignora si no corresponde (fecha del 25 de marzo en adelante o calendario gregoriano), sin lanzar.
  assert.equal(P.calcular({ ...v, mes: '7', estiloAntiguo: true }).estiloAntiguo, false);
  assert.equal(P.calcular({ ...base, estiloAntiguo: true }).estiloAntiguo, false);
  assert.equal(P.calcular({ ...v, mes: '7' }).dobleFecha, null);
});

test('calcular: lo inválido lanza con un mensaje para mostrar, no un error interno', () => {
  assert.throws(() => P.calcular(con({ anio: '1900', mes: '2', dia: '29' })), /no existe/);
  assert.throws(() => P.calcular(con({ hora: '25' })), /Escribe la hora como un número/);
  assert.throws(() => P.calcular(con({ zona: '20' })), /Escribe la diferencia con UT/);
  assert.throws(() => P.calcular(con({ anio: 'x' })), /número entero/);
});

test('calcular: una fecha que no existe se nombra como la escribió la persona, no con el año astronómico', () => {
  const mensaje = (cambios) => {
    try { P.calcular(con(cambios)); } catch (e) { return e.message; }
    return null;
  };
  assert.equal(mensaje({ anio: '44', era: 'aC', mes: '2', dia: '30', calendario: 'juliano' }),
    'El 30 de febrero de 44 a. C. no existe en el calendario juliano.');
  assert.equal(mensaje({ anio: '1900', mes: '2', dia: '29' }), 'El 29 de febrero de 1900 d. C. no existe en el calendario gregoriano.');
  // En estilo antiguo, el 29 de febrero de «1699» es el de 1700, bisiesto en el juliano: existe solo con la casilla marcada.
  const bisiesto = { anio: '1699', mes: '2', dia: '29', calendario: 'juliano' };
  assert.match(mensaje(bisiesto), /no existe/);
  assert.equal(mensaje({ ...bisiesto, estiloAntiguo: true }), null);
});

test('calcular: una hora o una zona ilegibles lanzan; solo si están vacías se calcula sin hora y con UT 0', () => {
  assert.throws(() => P.calcular(con({ hora: P.ILEGIBLE })), /Escribe la hora/);
  assert.throws(() => P.calcular(con({ zona: P.ILEGIBLE })), /Escribe la diferencia con UT/);
  assert.throws(() => P.calcular(con({ hora: '24' })), /Escribe la hora/);
  assert.throws(() => P.calcular(con({ hora: '-1' })), /Escribe la hora/);
  assert.equal(P.calcular(con({ hora: '', zona: '' })).resultado.preciso, false);
  assert.equal(P.calcular(con({ hora: '0', zona: '-14' })).resultado.preciso, true);
});
