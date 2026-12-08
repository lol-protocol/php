'use strict';

const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { spawnSync } = require('node:child_process');

const E = require('../js/efemerides.js');
const MODELO = require('../js/datos.js');
const RAIZ = path.join(__dirname, '..');
const REFERENCIA = JSON.parse(fs.readFileSync(path.join(RAIZ, 'datos', 'referencia-horizons.json'), 'utf8'));

function diferencia(a, b) {
  return ((a - b + 540) % 360 + 360) % 360 - 180;
}

function cerca(obtenido, esperado, tolerancia, mensaje) {
  assert.ok(Math.abs(obtenido - esperado) <= tolerancia, `${mensaje || ''} esperado ${esperado} ± ${tolerancia}, obtenido ${obtenido}`);
}

// ---------- Calendarios ----------

test('día juliano: ejemplos de Meeus («Astronomical Algorithms», cap. 7)', () => {
  assert.equal(E.diaJuliano(2000, 1, 1.5, 'gregoriano'), 2451545.0);
  assert.equal(E.diaJuliano(1987, 1, 27, 'gregoriano'), 2446822.5);
  assert.equal(E.diaJuliano(1987, 6, 19.5, 'gregoriano'), 2446966.0);
  assert.equal(E.diaJuliano(1988, 1, 27, 'gregoriano'), 2447187.5);
  assert.equal(E.diaJuliano(1900, 1, 1, 'gregoriano'), 2415020.5);
  assert.equal(E.diaJuliano(1600, 12, 31, 'gregoriano'), 2305812.5);
  assert.equal(E.diaJuliano(837, 4, 10.3, 'juliano'), 2026871.8);
  assert.equal(E.diaJuliano(-1000, 2, 29, 'juliano'), 1355866.5);
  assert.equal(E.diaJuliano(-4712, 1, 1.5, 'juliano'), 0.0);
  assert.equal(E.diaJuliano(333, 1, 27.5, 'juliano'), 1842713.0);
});

test('la reforma de 1582: el 4 de octubre juliano es el día antes del 15 gregoriano', () => {
  assert.equal(E.diaJuliano(1582, 10, 4, 'juliano') + 1, E.diaJuliano(1582, 10, 15, 'gregoriano'));
  assert.equal(E.JD_REFORMA, E.diaJuliano(1582, 10, 15, 'gregoriano'));
});

test('fecha → día juliano → fecha es la identidad en los dos calendarios y todo el rango', () => {
  let n = 0;
  for (const calendario of E.CALENDARIOS) {
    for (let anio = E.ANIO_MINIMO; anio <= E.ANIO_MAXIMO; anio += 7) {
      for (const [mes, dia] of [[1, 1], [2, 28], [3, 1], [7, 15], [12, 31]]) {
        const jd = E.validarFecha(anio, mes, dia, calendario);
        const f = E.fechaDeDiaJuliano(jd, calendario);
        assert.deepEqual([f.anio, f.mes, f.dia], [anio, mes, dia], `${calendario} ${anio}-${mes}-${dia}`);
        n++;
      }
    }
  }
  assert.ok(n > 4000);
});

test('los días son consecutivos: cada día juliano sigue al anterior, sin saltos ni repeticiones', () => {
  for (const calendario of E.CALENDARIOS) {
    let jd = E.diaJuliano(1580, 1, 1, calendario);
    let previa = E.fechaDeDiaJuliano(jd, calendario);
    for (let i = 0; i < 3000; i++) {
      jd += 1;
      const f = E.fechaDeDiaJuliano(jd, calendario);
      const delMismoMes = f.anio === previa.anio && f.mes === previa.mes && f.dia === previa.dia + 1;
      const mesNuevo = f.dia === 1 && (f.mes === previa.mes + 1 || (previa.mes === 12 && f.mes === 1 && f.anio === previa.anio + 1));
      assert.ok(delMismoMes || mesNuevo, `${calendario}: ${JSON.stringify(previa)} → ${JSON.stringify(f)}`);
      previa = f;
    }
  }
});

test('el 29 de febrero: 1900 existe en el calendario juliano y no en el gregoriano; 2000 existe en los dos', () => {
  assert.doesNotThrow(() => E.validarFecha(1900, 2, 29, 'juliano'));
  assert.throws(() => E.validarFecha(1900, 2, 29, 'gregoriano'), RangeError);
  assert.doesNotThrow(() => E.validarFecha(2000, 2, 29, 'gregoriano'));
  assert.doesNotThrow(() => E.validarFecha(2000, 2, 29, 'juliano'));
  assert.throws(() => E.validarFecha(2023, 2, 29, 'gregoriano'), RangeError);
  assert.throws(() => E.validarFecha(1901, 2, 29, 'juliano'), RangeError);
});

test('el año 0 existe (1 a. C.) y los años bisiestos negativos también', () => {
  assert.doesNotThrow(() => E.validarFecha(0, 2, 29, 'gregoriano'));
  assert.doesNotThrow(() => E.validarFecha(-4, 2, 29, 'juliano'));
  assert.throws(() => E.validarFecha(-1, 2, 29, 'juliano'), RangeError);
});

test('fechas que no existen o fuera del rango lanzan, con un mensaje que dice por qué', () => {
  assert.throws(() => E.validarFecha(2024, 4, 31, 'gregoriano'), /no existe en el calendario gregoriano/);
  assert.throws(() => E.validarFecha(2024, 13, 1, 'gregoriano'), /mes debe estar entre 1 y 12/);
  assert.throws(() => E.validarFecha(2024, 1, 0, 'gregoriano'), /dia debe estar entre 1 y 31/);
  assert.throws(() => E.validarFecha(-3001, 1, 1, 'gregoriano'), /anio debe estar entre -3000 y 3000/);
  assert.throws(() => E.validarFecha(3001, 1, 1, 'juliano'), RangeError);
  assert.throws(() => E.validarFecha(2000, 1, 1, 'antiguo'), /calendario debe ser/);
  assert.throws(() => E.validarFecha(2000.5, 1, 1, 'gregoriano'), TypeError);
  assert.throws(() => E.validarFecha('2000', 1, 1, 'gregoriano'), TypeError);
  assert.throws(() => E.validarFecha(2000, NaN, 1, 'gregoriano'), TypeError);
});

test('convertir de calendario', () => {
  assert.deepEqual(E.convertirFecha(1582, 10, 15, 'gregoriano', 'juliano'), { anio: 1582, mes: 10, dia: 5 });
  assert.deepEqual(E.convertirFecha(1582, 10, 4, 'juliano', 'gregoriano'), { anio: 1582, mes: 10, dia: 14 });
  assert.deepEqual(E.convertirFecha(1752, 9, 2, 'juliano', 'gregoriano'), { anio: 1752, mes: 9, dia: 13 });
  assert.deepEqual(E.convertirFecha(1918, 2, 14, 'gregoriano', 'juliano'), { anio: 1918, mes: 2, dia: 1 });
  assert.deepEqual(E.convertirFecha(1987, 1, 27, 'gregoriano', 'gregoriano'), { anio: 1987, mes: 1, dia: 27 });
  // Hoy los dos calendarios se llevan 13 días; en 1900 eran 12, y en el año 200 eran 0.
  assert.deepEqual(E.convertirFecha(2024, 3, 1, 'gregoriano', 'juliano'), { anio: 2024, mes: 2, dia: 17 });
  assert.deepEqual(E.convertirFecha(200, 3, 1, 'gregoriano', 'juliano'), { anio: 200, mes: 3, dia: 1 });
  assert.deepEqual(E.convertirFecha(200, 2, 28, 'gregoriano', 'juliano'), { anio: 200, mes: 2, dia: 29 });
});

test('«a. C.» se pasa al año astronómico: 1 a. C. es el año 0', () => {
  assert.equal(E.anioAstronomico(1, 'aC'), 0);
  assert.equal(E.anioAstronomico(44, 'aC'), -43);
  assert.equal(E.anioAstronomico(3001, 'aC'), -3000);
  assert.equal(E.anioAstronomico(2024, 'dC'), 2024);
  assert.throws(() => E.anioAstronomico(0, 'dC'), RangeError);
  assert.throws(() => E.anioAstronomico(5, 'ac'), RangeError);
  assert.throws(() => E.anioAstronomico(1.5, 'dC'), TypeError);
});

// ---------- Signos, fases, ayanamsa ----------

test('el signo de una longitud: los límites caen donde tienen que caer', () => {
  const s = (l) => E.signoDeLongitud(l);
  assert.deepEqual([s(0).signo, s(0).grado], ['aries', 0]);
  assert.equal(s(29.999).signo, 'aries');
  assert.equal(s(30).signo, 'tauro');
  assert.equal(s(359.999).signo, 'piscis');
  assert.equal(s(360).signo, 'aries');
  assert.equal(s(-0.5).signo, 'piscis');
  assert.equal(s(725).signo, 'aries');
  E.SIGNOS.forEach((id, i) => assert.equal(s(i * 30 + 15).signo, id));
  cerca(s(100).grado, 10, 1e-12);
  assert.equal(s(100).indice, 3);
});

test('el orden de los signos coincide con el de signos-zodiacales/ (si está al lado)', (t) => {
  const ruta = path.join(RAIZ, '..', 'signos-zodiacales', 'datos', 'signos.json');
  if (!fs.existsSync(ruta)) return t.skip('no está signos-zodiacales/');
  const ids = JSON.parse(fs.readFileSync(ruta, 'utf8')).signos.filter((x) => x.tipo === 'occidental').map((x) => x.id);
  assert.deepEqual(E.SIGNOS, ids);
});

test('sideral: la ayanamsa de Lahiri resta ~24° (en 2000: 23,85°)', () => {
  cerca(E.ayanamsa(2451545.0), 23.85306, 1e-9);
  const r = E.signoDeLongitud(24, 'sideral', 2451545.0);
  assert.equal(r.signo, 'aries');
  cerca(r.grado, 0.14694, 1e-4);
  assert.equal(E.signoDeLongitud(10, 'sideral', 2451545.0).signo, 'piscis');
  assert.throws(() => E.signoDeLongitud(10, 'ptolemaico', 2451545.0), RangeError);
  // Sin el día juliano la ayanamsa sería la de ninguna fecha: se rechaza en vez de dar un signo equivocado en silencio.
  assert.throws(() => E.signoDeLongitud(10, 'sideral'), /hace falta jdUT/);
  assert.throws(() => E.signoDeLongitud(10, 'sideral', NaN), TypeError);
  assert.throws(() => E.signoDeLongitud(10, 'sideral', '2451545'), TypeError);
  assert.throws(() => E.signoDeLongitud(NaN), TypeError);
  assert.equal(E.signoDeLongitud(10).signo, 'aries'); // en tropical no hace falta
  // La ayanamsa crece con los años: 50,29″ al año.
  cerca(E.ayanamsa(2451545.0 + 365.25 * 100) - E.ayanamsa(2451545.0), 50.29 * 100 / 3600, 1e-9);
});

test('fases de la Luna: ocho, cada una en su tramo de 45°', () => {
  const casos = [[0, 'nueva'], [22.4, 'nueva'], [22.6, 'creciente'], [45, 'creciente'], [90, 'cuarto_creciente'], [135, 'gibosa_creciente'],
    [180, 'llena'], [225, 'gibosa_menguante'], [270, 'cuarto_menguante'], [315, 'menguante'], [337.4, 'menguante'], [337.6, 'nueva'], [359.9, 'nueva']];
  for (const [elong, fase] of casos) {
    assert.equal(E.faseLunar(100, 100 + elong).fase, fase, `elongación ${elong}`);
  }
  assert.equal(E.faseLunar(350, 10).elongacion, 20);
  cerca(E.faseLunar(0, 0).iluminacion, 0, 1e-12);
  cerca(E.faseLunar(0, 90).iluminacion, 0.5, 1e-12);
  cerca(E.faseLunar(0, 180).iluminacion, 1, 1e-12);
  assert.deepEqual(new Set(casos.map((c) => c[1])), new Set(E.FASES));
});

test('ΔT: la parábola de Morrison y Stephenson', () => {
  cerca(E.deltaT(E.diaJuliano(1820, 1, 1, 'gregoriano')), -20, 0.2);
  cerca(E.deltaT(E.diaJuliano(-500, 1, 1, 'juliano')), 17190, 700);
  assert.ok(E.deltaT(E.diaJuliano(-3000, 1, 1, 'juliano')) > E.deltaT(E.diaJuliano(-1000, 1, 1, 'juliano')));
});

// ---------- Hechos astronómicos conocidos ----------

test('el Sol: equinoccios y solsticios de 2000 (tiempos de las tablas del U. S. Naval Observatory)', () => {
  // 2000-03-20 07:35 UT: longitud 0°. 2000-06-21 01:48 UT: 90°. 2000-09-22 17:27 UT: 180°. 2000-12-21 13:37 UT: 270°.
  const casos = [[3, 20, 7 + 35 / 60, 0], [6, 21, 1 + 48 / 60, 90], [9, 22, 17 + 27 / 60, 180], [12, 21, 13 + 37 / 60, 270]];
  for (const [mes, dia, hora, lon] of casos) {
    const jd = E.diaJuliano(2000, mes, dia, 'gregoriano') + hora / 24;
    cerca(Math.abs(diferencia(E.longitudes(jd).sol, lon)), 0, 0.03, `${dia}/${mes}/2000`);
  }
});

test('la Luna: luna nueva y llena de enero de 2000, y el eclipse total de Sol de 1999-08-11', () => {
  const nueva = E.diaJuliano(2000, 1, 6, 'gregoriano') + (18 + 14 / 60) / 24;
  cerca(Math.abs(E.faseLunar(E.longitudes(nueva).sol, E.longitudes(nueva).luna).elongacion + 180) % 360 - 180, 0, 0.3, 'nueva');
  const llena = E.diaJuliano(2000, 1, 21, 'gregoriano') + (4 + 40 / 60) / 24;
  cerca(Math.abs(E.faseLunar(E.longitudes(llena).sol, E.longitudes(llena).luna).elongacion - 180), 0, 0.3, 'llena');
  const eclipse = E.diaJuliano(1999, 8, 11, 'gregoriano') + (11 + 3 / 60) / 24;
  const l = E.longitudes(eclipse);
  cerca(Math.abs(diferencia(l.luna, l.sol)), 0, 0.3, 'eclipse');
  assert.equal(E.signoDeLongitud(l.sol).signo, 'leo');
});

test('la Luna recorre entre 11 y 15,5° al día, y el Sol, cerca de 1°', () => {
  let jd = E.diaJuliano(2024, 1, 1, 'gregoriano');
  let previas = E.longitudes(jd);
  for (let i = 0; i < 400; i++) {
    jd += 1;
    const l = E.longitudes(jd);
    const luna = diferencia(l.luna, previas.luna);
    const sol = diferencia(l.sol, previas.sol);
    assert.ok(luna > 11 && luna < 15.6, `luna ${luna}`);
    assert.ok(sol > 0.9 && sol < 1.1, `sol ${sol}`);
    previas = l;
  }
});

test('Mercurio y Venus nunca se alejan del Sol más de 28° y 48°', () => {
  let jd = E.diaJuliano(2000, 1, 1, 'gregoriano');
  let maxMercurio = 0;
  let maxVenus = 0;
  for (let i = 0; i < 800; i++) {
    jd += 1;
    const l = E.longitudes(jd);
    maxMercurio = Math.max(maxMercurio, Math.abs(diferencia(l.mercurio, l.sol)));
    maxVenus = Math.max(maxVenus, Math.abs(diferencia(l.venus, l.sol)));
  }
  assert.ok(maxMercurio > 20 && maxMercurio < 28.5, `Mercurio ${maxMercurio}`);
  assert.ok(maxVenus > 40 && maxVenus < 48.5, `Venus ${maxVenus}`);
});

test('los planetas exteriores retroceden alguna vez (movimiento retrógrado)', () => {
  for (const c of ['marte', 'jupiter', 'saturno', 'urano', 'neptuno']) {
    let jd = E.diaJuliano(2020, 1, 1, 'gregoriano');
    let previa = E.longitudes(jd)[c];
    let retrogrado = false;
    for (let i = 0; i < 800 && !retrogrado; i++) {
      jd += 1;
      const lon = E.longitudes(jd)[c];
      if (diferencia(lon, previa) < 0) retrogrado = true;
      previa = lon;
    }
    assert.ok(retrogrado, c);
  }
});

// ---------- Exactitud contra JPL Horizons ----------

test('contra JPL Horizons: todos los cuerpos en las 157 fechas quedan a menos de 1° (solo el modelo, en TT)', () => {
  assert.ok(REFERENCIA.jds.length >= 150);
  const peor = {};
  for (const jdTT of REFERENCIA.jds) {
    const anio = 2000 + (jdTT - 2451545) / 365.25;
    const jdUT = jdTT - E.deltaT(jdTT) / 86400; // Horizons da TT: longitudes() espera UT y vuelve a sumar ΔT
    const l = E.longitudes(jdUT);
    for (const c of E.CUERPOS) {
      const d = Math.abs(diferencia(l[c], REFERENCIA.longitudes[c][String(jdTT)]));
      assert.ok(d < 1, `${c} a ${anio.toFixed(0)}: ${d}`);
      peor[c] = Math.max(peor[c] || 0, d);
    }
  }
  assert.deepEqual(Object.keys(peor).sort(), [...E.CUERPOS].sort());
});

test('contra JPL Horizons, de punta a punta (con ΔT): cada cuerpo queda dentro de la incertidumbre que declara el modelo', () => {
  const peor = {};
  for (const jd of REFERENCIA.jds) {
    const l = E.longitudes(jd);
    for (const c of E.CUERPOS) {
      const d = Math.abs(diferencia(l[c], REFERENCIA.longitudes_ut[c][String(jd)]));
      const tope = E.incertidumbre(c, jd);
      assert.ok(d <= tope, `${c} a ${(2000 + (jd - 2451545) / 365.25).toFixed(0)}: ${d.toFixed(3)}° pasa su incertidumbre de ${tope}°`);
      assert.ok(tope < 1, `${c}: la incertidumbre declarada (${tope}°) no puede pasar de 1°`);
      const k = c + ':' + tope;
      peor[k] = Math.max(peor[k] || 0, d);
    }
  }
  // La incertidumbre no puede ser holgada sin medida: en cada cuerpo y tramo con datos, lo declarado es a lo sumo
  // 2,5 veces lo medido más 0,03° (si no, avisaría de «dudoso» donde no hace falta).
  for (const [k, medido] of Object.entries(peor)) {
    const tope = Number(k.split(':')[1]);
    assert.ok(tope <= medido * 2.5 + 0.03, `${k}: se declara ${tope}° y lo peor medido es ${medido.toFixed(3)}°`);
  }
});

test('la incertidumbre declarada cambia en los años -1000, 1800 y 2050 y existe para todos los cuerpos', () => {
  const T = MODELO.incertidumbre_grados;
  assert.deepEqual(T.tramos_hasta_anio, [-1000, 1800, 2050]);
  assert.deepEqual(Object.keys(T.por_cuerpo).sort(), [...E.CUERPOS].sort());
  const jd = (anio) => E.diaJuliano(anio, 6, 1, 'gregoriano');
  for (const c of E.CUERPOS) {
    assert.equal(T.por_cuerpo[c].length, 4);
    assert.equal(E.incertidumbre(c, jd(-3000)), T.por_cuerpo[c][0]);
    assert.equal(E.incertidumbre(c, jd(-1001)), T.por_cuerpo[c][0]);
    assert.equal(E.incertidumbre(c, jd(-999)), T.por_cuerpo[c][1]);
    assert.equal(E.incertidumbre(c, jd(1799)), T.por_cuerpo[c][1]);
    assert.equal(E.incertidumbre(c, jd(1801)), T.por_cuerpo[c][2]);
    assert.equal(E.incertidumbre(c, jd(2049)), T.por_cuerpo[c][2]);
    assert.equal(E.incertidumbre(c, jd(2051)), T.por_cuerpo[c][3]);
  }
  assert.throws(() => E.incertidumbre('pluton', jd(2000)), RangeError);
});

test('contra JPL Horizons: entre 1800 y 2050 el error es de pocas centésimas de grado, salvo Júpiter y Saturno (< 0,25°)', () => {
  let n = 0;
  for (const jdTT of REFERENCIA.jds) {
    if (jdTT < 2378496.5 || jdTT > 2469807.5) continue;
    const l = E.longitudes(jdTT - E.deltaT(jdTT) / 86400);
    for (const c of E.CUERPOS) {
      const d = Math.abs(diferencia(l[c], REFERENCIA.longitudes[c][String(jdTT)]));
      assert.ok(d < (c === 'jupiter' || c === 'saturno' ? 0.25 : 0.05), `${c}: ${d}`);
    }
    n++;
  }
  assert.ok(n >= 60, `solo ${n} fechas entre 1800 y 2050`);
});

function filasDeTabla(texto, inicio) {
  // Las filas de la tabla que sigue a la línea `inicio` (que empieza con «| »): celdas sin los negritas ni la coma decimal.
  const lineas = texto.split('\n');
  const i = lineas.findIndex((l) => l.startsWith(inicio));
  assert.ok(i >= 0, `no encuentro «${inicio}» en el README`);
  const filas = [];
  for (let k = i + 2; k < lineas.length && lineas[k].startsWith('|'); k++) {
    filas.push(lineas[k].split('|').slice(1, -1).map((c) => c.trim().replace(/\*\*/g, '')));
  }
  return filas;
}

test('las dos tablas de exactitud del README son las que mide el código (el máximo medido, redondeado a 0,01°)', () => {
  const readme = fs.readFileSync(path.join(RAIZ, 'README.md'), 'utf8');
  const redondeado = (x) => x.toFixed(2).replace('.', ',');
  const tramo = (anio) => (anio < -1000 ? 0 : anio < 1000 ? 1 : anio < 1800 ? 2 : anio < 2050 ? 3 : 4);
  const maximos = Array.from({ length: 5 }, () => ({}));
  const cuantas = [0, 0, 0, 0, 0];
  for (const jd of REFERENCIA.jds) {
    const t = tramo(2000 + (jd - 2451545) / 365.25);
    cuantas[t]++;
    const l = E.longitudes(jd - E.deltaT(jd) / 86400);
    for (const c of E.CUERPOS) maximos[t][c] = Math.max(maximos[t][c] || 0, Math.abs(diferencia(l[c], REFERENCIA.longitudes[c][String(jd)])));
  }
  const filas = filasDeTabla(readme, '| Tramo |');
  assert.equal(filas.length, 5);
  filas.forEach((fila, t) => {
    assert.equal(fila[0].match(/\((\d+)/)[1], String(cuantas[t]), `fechas de la fila ${t}`);
    E.CUERPOS.forEach((c, i) => assert.equal(fila[i + 1], redondeado(maximos[t][c]), `fila ${t}, ${c}`));
  });
  // La incertidumbre declarada: la segunda tabla es la de datos/modelo.json, celda por celda.
  const declarada = filasDeTabla(readme, '| Hasta el año |');
  assert.equal(declarada.length, 4);
  declarada.forEach((fila, t) => E.CUERPOS.forEach((c, i) => {
    assert.equal(fila[i + 1], MODELO.incertidumbre_grados.por_cuerpo[c][t].toFixed(2).replace('.', ','), `incertidumbre ${t}, ${c}`);
  }));
});

test('la referencia es independiente de la precesión: sin ella el error pasa de 1° (control negativo)', () => {
  // Si alguien quitara la precesión, las pruebas de arriba tendrían que fallar: se comprueba que esa cuenta cambia mucho.
  const jdTT = REFERENCIA.jds.find((j) => j < 2451545 - 36525 * 10);
  const l = E.longitudes(jdTT - E.deltaT(jdTT) / 86400);
  const t = (jdTT - 2451545) / 36525;
  const precesion = (MODELO.precesion_segundos[0] * t + MODELO.precesion_segundos[1] * t * t) / 3600;
  assert.ok(Math.abs(precesion) > 1, `precesión ${precesion}`);
  const sinPrecesion = ((l.sol - precesion) % 360 + 360) % 360;
  assert.ok(Math.abs(diferencia(sinPrecesion, REFERENCIA.longitudes.sol[String(jdTT)])) > 1);
});

test('las tablas del JPL cambian en 1800 y en 2050: el salto en el cambio de tabla no pasa de 0,6°', () => {
  for (const jd of [2451545.0 - 36525 * 2, 2451545.0 + 36525 * 0.5]) {
    const antes = E.longitudes(jd - 0.001);
    const despues = E.longitudes(jd + 0.001);
    for (const c of E.CUERPOS) {
      assert.ok(Math.abs(diferencia(despues[c], antes[c])) < (c === 'luna' ? 0.1 : 0.6), `${c} en ${jd}`);
    }
  }
});

// ---------- Posiciones de una fecha ----------

test('con hora exacta hay un solo signo por cuerpo; sin hora, la Luna puede tener dos', () => {
  const exacta = E.posicionesDeUnaFecha(1987, 1, 27, 'gregoriano', { hora: 14.5, zona: -5 });
  assert.equal(exacta.preciso, true);
  for (const c of E.CUERPOS) assert.equal(exacta.signos[c].length, 1);
  assert.equal(exacta.cuerpos.sol.signo, 'acuario');
  const aproximada = E.posicionesDeUnaFecha(1987, 1, 27, 'gregoriano');
  assert.equal(aproximada.preciso, false);
  let con2 = 0;
  for (let d = 1; d <= 28; d++) {
    const p = E.posicionesDeUnaFecha(2024, 2, d, 'gregoriano');
    assert.ok(p.signos.luna.length <= 2);
    assert.ok(p.signos.sol.length >= 1);
    if (p.signos.luna.length === 2) con2++;
  }
  // La Luna cambia de signo cada 2,3 días: en 28 días lo hace unas 12 veces.
  assert.ok(con2 >= 10 && con2 <= 14, `con2=${con2}`);
});

test('la hora y la zona mueven el instante: las 0 h en UT+3 son las 21 h UT del día anterior', () => {
  const a = E.posicionesDeUnaFecha(2000, 1, 6, 'gregoriano', { hora: 0, zona: 3 });
  const b = E.posiciones(E.diaJuliano(2000, 1, 5, 'gregoriano') + 21 / 24);
  assert.equal(a.jd, b.jd);
  assert.equal(a.cuerpos.luna.longitud, b.cuerpos.luna.longitud);
});

test('sin hora, el signo que sale es el del mediodía y está entre los posibles', () => {
  for (const [y, m, d] of [[1987, 1, 27], [1066, 10, 14], [2000, 1, 21], [1918, 2, 14]]) {
    const p = E.posicionesDeUnaFecha(y, m, d, y < 1582 ? 'juliano' : 'gregoriano');
    for (const c of E.CUERPOS) assert.ok(p.signos[c].includes(p.cuerpos[c].signo), `${c} ${y}-${m}-${d}`);
  }
});

test('un planeta que cruza un límite y retrocede el mismo día pasa por los dos signos (Mercurio, 4 de enero de 1970)', () => {
  const p = E.posicionesDeUnaFecha(1970, 1, 4, 'gregoriano');
  assert.deepEqual(p.signos.mercurio, ['capricornio', 'acuario']);
  // Control negativo: mirar solo el principio y el final del día, como se hacía, se pierde un signo o los deja iguales.
  const jd0 = E.validarFecha(1970, 1, 4, 'gregoriano');
  const inicio = E.posiciones(jd0).cuerpos.mercurio.signo;
  const fin = E.posiciones(jd0 + 1 - 1e-9).cuerpos.mercurio.signo;
  assert.ok(new Set([inicio, fin]).size < p.signos.mercurio.length, `${inicio} → ${fin}`);
});

test('los signos posibles incluyen siempre el del principio, el del mediodía y el del final del día, y no se repiten', () => {
  for (let d = 1; d <= 31; d++) {
    const p = E.posicionesDeUnaFecha(2024, 1, d, 'gregoriano', { sistema: d % 2 ? 'tropical' : 'sideral' });
    const jd0 = E.validarFecha(2024, 1, d, 'gregoriano');
    for (const c of E.CUERPOS) {
      assert.equal(new Set(p.signos[c]).size, p.signos[c].length);
      for (const jd of [jd0, jd0 + 0.5, jd0 + 1 - 1e-9]) {
        assert.ok(p.signos[c].includes(E.posiciones(jd, p.sistema).cuerpos[c].signo), `${c} ${d}`);
      }
    }
  }
});

test('margen al límite del signo: cuánto falta, qué signo hay al otro lado y si el resultado es dudoso', () => {
  const m = (l) => E.margenDeSigno(l);
  cerca(m(10).margen, 10, 1e-12);
  assert.equal(m(10).vecino, 'piscis');
  cerca(m(29).margen, 1, 1e-12);
  assert.equal(m(29).vecino, 'tauro');
  cerca(m(359).margen, 1, 1e-12);
  assert.equal(m(359).vecino, 'aries'); // piscis → aries da la vuelta
  assert.equal(m(0).vecino, 'piscis');
  assert.equal(m(0).margen, 0);
  assert.equal(m(15).vecino, 'tauro');
  cerca(m(15).margen, 15, 1e-12);
  // Con una longitud en la cúspide el Sol sale «dudoso» (su incertidumbre en 2000 es 0,03°) y a 1° no.
  const jd = E.diaJuliano(2000, 3, 20, 'gregoriano') + 0.3; // equinoccio: el Sol está a pocos minutos de 0°
  const p = E.posiciones(jd);
  assert.ok(p.cuerpos.sol.margen_grados < 0.1);
  assert.equal(p.cuerpos.sol.incertidumbre_grados, E.incertidumbre('sol', jd));
  assert.equal(p.cuerpos.sol.dudoso, p.cuerpos.sol.margen_grados < p.cuerpos.sol.incertidumbre_grados);
  for (const c of E.CUERPOS) {
    const q = p.cuerpos[c];
    assert.equal(q.dudoso, q.margen_grados < q.incertidumbre_grados);
    assert.ok(q.margen_grados >= 0 && q.margen_grados <= 15);
    assert.notEqual(q.signo_vecino, q.signo);
  }
  const dudosos = E.posiciones(E.diaJuliano(2000, 3, 20, 'gregoriano') + 0.2);
  assert.equal(dudosos.cuerpos.sol.dudoso, dudosos.cuerpos.sol.margen_grados < 0.03);
});

test('estilo antiguo: el año que empieza el 25 de marzo y la doble fecha', () => {
  assert.equal(E.anioDeEstiloAntiguo(1731, 2, 1), 1732);
  assert.equal(E.anioDeEstiloAntiguo(1731, 3, 24), 1732);
  assert.equal(E.anioDeEstiloAntiguo(1731, 3, 25), 1731);
  assert.equal(E.anioDeEstiloAntiguo(1731, 12, 31), 1731);
  assert.equal(E.anioDeEstiloAntiguo(1731, 1, 1), 1732);
  assert.equal(E.dobleFecha(1731, 2, 1), '1731/32');
  assert.equal(E.dobleFecha(1704, 1, 1), '1704/05');
  assert.equal(E.dobleFecha(1699, 1, 1), '1699/1700');
  assert.equal(E.dobleFecha(1731, 3, 24), '1731/32');
  assert.equal(E.dobleFecha(1731, 3, 25), null);
  assert.equal(E.dobleFecha(1731, 7, 4), null);
  assert.throws(() => E.anioDeEstiloAntiguo(1731.5, 2, 1));
  assert.throws(() => E.dobleFecha(1731, 'feb', 1));
});

test('anioDesdeMarzo: 1 de febrero de «1731» se calcula como 1 de febrero de 1732, y solo con el calendario juliano', () => {
  const antiguo = E.posicionesDeUnaFecha(1731, 2, 1, 'juliano', { anioDesdeMarzo: true });
  const moderno = E.posicionesDeUnaFecha(1732, 2, 1, 'juliano');
  assert.equal(antiguo.jd, moderno.jd);
  assert.deepEqual(antiguo.fecha_calculada, { anio: 1732, mes: 2, dia: 1, calendario: 'juliano' });
  // Sin la opción, es el año 1731 y la fecha calculada lo dice.
  const sin = E.posicionesDeUnaFecha(1731, 2, 1, 'juliano');
  assert.notEqual(sin.jd, antiguo.jd);
  assert.deepEqual(sin.fecha_calculada, { anio: 1731, mes: 2, dia: 1, calendario: 'juliano' });
  // Del 25 de marzo en adelante el año no cambia.
  assert.equal(E.posicionesDeUnaFecha(1731, 3, 25, 'juliano', { anioDesdeMarzo: true, hora: 12 }).fecha_calculada.anio, 1731);
  assert.equal(E.posicionesDeUnaFecha(1731, 3, 24, 'juliano', { anioDesdeMarzo: true, hora: 12 }).fecha_calculada.anio, 1732);
  assert.throws(() => E.posicionesDeUnaFecha(1731, 2, 1, 'gregoriano', { anioDesdeMarzo: true }), /solo vale con el calendario 'juliano'/);
  assert.throws(() => E.posicionesDeUnaFecha(3000, 2, 1, 'juliano', { anioDesdeMarzo: true }), RangeError); // pasaría a 3001
});

test('un negativo diminuto no se redondea a 360: el grado queda en [0, 30) y la elongación en [0, 360)', () => {
  for (const x of [-1e-15, -1e-300, -Number.MIN_VALUE, -0]) {
    const g = E.signoDeLongitud(x);
    assert.equal(g.signo, 'aries', String(x));
    assert.ok(g.grado >= 0 && g.grado < 30, `grado ${g.grado}`);
    const f = E.faseLunar(0, x);
    assert.ok(f.elongacion >= 0 && f.elongacion < 360, `elongación ${f.elongacion}`);
    assert.equal(E.margenDeSigno(x).vecino, 'piscis');
  }
  for (const x of [359.99999999999994, 360 - 1e-13]) assert.equal(E.signoDeLongitud(x).signo, 'piscis');
});

test('las funciones de bajo nivel rechazan lo que no es un número (en vez de devolver NaN o null en silencio)', () => {
  const malos = [undefined, null, NaN, Infinity, -Infinity, '2000', true, {}, []];
  for (const m of malos) {
    const txt = String(typeof m === 'object' ? JSON.stringify(m) : m);
    assert.throws(() => E.diaJuliano(m, 1, 1, 'gregoriano'), TypeError, 'diaJuliano anio ' + txt);
    assert.throws(() => E.diaJuliano(2000, m, 1, 'gregoriano'), TypeError, 'diaJuliano mes ' + txt);
    assert.throws(() => E.diaJuliano(2000, 1, m, 'gregoriano'), TypeError, 'diaJuliano dia ' + txt);
    assert.throws(() => E.fechaDeDiaJuliano(m, 'gregoriano'), TypeError, 'fechaDeDiaJuliano ' + txt);
    assert.throws(() => E.deltaT(m), TypeError, 'deltaT ' + txt);
    assert.throws(() => E.ayanamsa(m), TypeError, 'ayanamsa ' + txt);
    assert.throws(() => E.incertidumbre('sol', m), TypeError, 'incertidumbre ' + txt);
    assert.throws(() => E.faseLunar(m, 0), TypeError, 'faseLunar sol ' + txt);
    assert.throws(() => E.faseLunar(0, m), TypeError, 'faseLunar luna ' + txt);
    assert.throws(() => E.margenDeSigno(m), TypeError, 'margenDeSigno ' + txt);
  }
  assert.throws(() => E.diaJuliano(2000, 1.5, 1, 'gregoriano'), TypeError);
  assert.throws(() => E.diaJuliano(1999.5, 1, 1, 'gregoriano'), TypeError);
  assert.throws(() => E.diaJuliano(2000, 0, 1, 'gregoriano'), RangeError);
  assert.throws(() => E.diaJuliano(2000, 13, 1, 'gregoriano'), RangeError);
  cerca(E.diaJuliano(2000, 1, 1.5, 'gregoriano'), 2451545.0, 1e-9); // el día con decimales sigue valiendo (es la hora)
  cerca(E.diaJuliano(-4712, 1, 1.5, 'juliano'), 0, 1e-9); // y los años fuera del rango del cálculo, para los ejemplos de Meeus
});

test('anioDesdeMarzo solo acepta verdadero o falso; el estilo antiguo, años desde 1 y fechas con mes y día posibles', () => {
  for (const x of ['no', 'false', 1, 0, null, {}]) {
    assert.throws(() => E.posicionesDeUnaFecha(1731, 2, 1, 'juliano', { anioDesdeMarzo: x }), TypeError, String(x));
  }
  assert.equal(E.posicionesDeUnaFecha(1731, 2, 1, 'juliano', { anioDesdeMarzo: false }).fecha_calculada.anio, 1731);
  assert.equal(E.posicionesDeUnaFecha(1731, 2, 1, 'juliano', { anioDesdeMarzo: undefined }).fecha_calculada.anio, 1731);
  for (const [a, m, d] of [[0, 2, 1], [-44, 3, 15], [1731, 0, 1], [1731, 13, 1], [1731, 2, 0], [1731, 2, 32]]) {
    assert.throws(() => E.anioDeEstiloAntiguo(a, m, d), RangeError, `${a}-${m}-${d}`);
    assert.throws(() => E.dobleFecha(a, m, d), RangeError, `${a}-${m}-${d}`);
  }
});

test('el día juliano coincide con fórmulas independientes (Fliegel y Van Flandern; la juliana de Wikipedia) en todos los días del rango', () => {
  const fl = Math.floor;
  const bisJ = (y) => ((y % 4) + 4) % 4 === 0;
  const bisG = (y) => (bisJ(y) && ((y % 100) + 100) % 100 !== 0) || ((y % 400) + 400) % 400 === 0;
  const dias = (y, m, bis) => [31, bis(y) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31][m - 1];
  let n = 0;
  for (let y = -3000; y <= 3000; y++) {
    for (let m = 1; m <= 12; m++) {
      for (let d = 1; d <= dias(y, m, bisJ); d++) {
        const jdn = 367 * y - Math.trunc(7 * (y + 5001 + Math.trunc((m - 9) / 7)) / 4) + Math.trunc(275 * m / 9) + d + 1729777;
        if (E.diaJuliano(y, m, d, 'juliano') !== jdn - 0.5) assert.fail(`juliano ${y}-${m}-${d}`);
        n++;
      }
      for (let d = 1; d <= dias(y, m, bisG); d++) {
        const a = fl((14 - m) / 12), yy = y + 4800 - a, mm = m + 12 * a - 3;
        const jdn = d + fl((153 * mm + 2) / 5) + 365 * yy + fl(yy / 4) - fl(yy / 100) + fl(yy / 400) - 32045;
        if (E.diaJuliano(y, m, d, 'gregoriano') !== jdn - 0.5) assert.fail(`gregoriano ${y}-${m}-${d}`);
        n++;
      }
    }
  }
  assert.ok(n > 4.3e6, `solo ${n} días`);
});

test('las entradas inválidas lanzan en posicionesDeUnaFecha y en longitudes', () => {
  assert.throws(() => E.posicionesDeUnaFecha(2024, 2, 30, 'gregoriano'), RangeError);
  assert.throws(() => E.posicionesDeUnaFecha(2024, 2, 1, 'gregoriano', { hora: 24 }), RangeError);
  assert.throws(() => E.posicionesDeUnaFecha(2024, 2, 1, 'gregoriano', { hora: -1 }), RangeError);
  assert.throws(() => E.posicionesDeUnaFecha(2024, 2, 1, 'gregoriano', { zona: 15 }), RangeError);
  assert.throws(() => E.posicionesDeUnaFecha(2024, 2, 1, 'gregoriano', { sistema: 'x' }), RangeError);
  assert.throws(() => E.posicionesDeUnaFecha(2024, 2, 1, 'maya'), RangeError);
  assert.throws(() => E.longitudes(NaN), TypeError);
  assert.throws(() => E.longitudes('2451545'), TypeError);
  assert.throws(() => E.longitudes(E.diaJuliano(-3001, 1, 1, 'juliano')), RangeError);
  assert.throws(() => E.longitudes(E.diaJuliano(3002, 1, 1, 'juliano')), RangeError);
  assert.doesNotThrow(() => E.longitudes(E.diaJuliano(-3000, 1, 2, 'juliano')));
  assert.doesNotThrow(() => E.longitudes(E.diaJuliano(3000, 12, 31, 'gregoriano')));
});

test('el primer y el último día del rango se calculan en los dos calendarios, con cualquier hora y huso', () => {
  // El juliano y el gregoriano se llevan decenas de días en los extremos: una fecha que validarFecha acepta no puede fallar después.
  for (const calendario of E.CALENDARIOS) {
    for (const [anio, mes, dia] of [[E.ANIO_MINIMO, 1, 1], [E.ANIO_MAXIMO, 12, 31]]) {
      for (const opciones of [{}, { hora: 0, zona: 14 }, { hora: 0, zona: -14 }, { hora: 23.99, zona: 14 }, { hora: 23.99, zona: -14 }, { sistema: 'sideral' }]) {
        assert.doesNotThrow(() => E.posicionesDeUnaFecha(anio, mes, dia, calendario, opciones), `${calendario} ${anio}-${mes}-${dia} ${JSON.stringify(opciones)}`);
      }
    }
  }
  // Y justo fuera de esos extremos sí falla: el rango no se ensancha de más.
  assert.throws(() => E.longitudes(E.JD_MINIMO - 0.5), RangeError);
  assert.throws(() => E.longitudes(E.JD_MAXIMO + 0.5), RangeError);
  assert.ok(E.JD_MAXIMO - E.diaJuliano(3000, 12, 31, 'gregoriano') < 25, 'el margen sobre el último día gregoriano es la diferencia entre calendarios (21 días en el 3000) más 3');
});

test('las longitudes siempre están en [0, 360) y no son NaN, en todo el rango', () => {
  for (let anio = -3000; anio <= 3000; anio += 13) {
    const l = E.longitudes(E.diaJuliano(anio, 6, 15, anio < 1582 ? 'juliano' : 'gregoriano'));
    for (const c of E.CUERPOS) assert.ok(l[c] >= 0 && l[c] < 360, `${c} ${anio}: ${l[c]}`);
  }
});

// ---------- Datos y generador ----------

test('el modelo está completo: 8 cuerpos con 6 elementos y su velocidad en cada tabla, 4 gigantes con b, c, s y f, 32 términos lunares', () => {
  const cuerpos = ['mercurio', 'venus', 'tierra_luna', 'marte', 'jupiter', 'saturno', 'urano', 'neptuno'];
  for (const tabla of [MODELO.tabla1.elementos, MODELO.tabla2.elementos]) {
    assert.deepEqual(Object.keys(tabla), cuerpos);
    for (const c of cuerpos) {
      assert.deepEqual(Object.keys(tabla[c]), MODELO.orden_elementos);
      for (const k of MODELO.orden_elementos) {
        assert.equal(tabla[c][k].length, 2);
        assert.ok(tabla[c][k].every(Number.isFinite));
      }
    }
  }
  assert.deepEqual(Object.keys(MODELO.tabla2.terminos_m), ['jupiter', 'saturno', 'urano', 'neptuno']);
  assert.equal(MODELO.terminos_lunares.length, 32);
  assert.equal(MODELO.signos.length, 12);
  assert.equal(MODELO.fases.length, 8);
  assert.equal(MODELO.cuerpos.length, 9);
  // Los semiejes son los de los planetas (en ua): una columna cambiada de sitio se vería aquí.
  const semieje = Object.fromEntries(cuerpos.map((c) => [c, MODELO.tabla1.elementos[c].a[0]]));
  assert.ok(semieje.mercurio < semieje.venus && semieje.venus < semieje.tierra_luna && semieje.tierra_luna < semieje.marte);
  assert.ok(semieje.marte < semieje.jupiter && semieje.jupiter < semieje.saturno && semieje.saturno < semieje.urano && semieje.urano < semieje.neptuno);
  // La tercera ley de Kepler con la velocidad media: L̇ (°/siglo) · a^1,5 es casi constante (360° · 100 / 365,25 d ≈ 98,6 por año).
  for (const c of cuerpos) {
    const revolucionesPorSiglo = MODELO.tabla1.elementos[c].L[1] / 360;
    cerca(revolucionesPorSiglo * Math.pow(MODELO.tabla1.elementos[c].a[0], 1.5), 100, 0.5, c);
  }
});

test('generar.js --comprobar: js/datos.js y datos/vectores.json están al día con el modelo y con efemerides.js', () => {
  const r = spawnSync(process.execPath, [path.join(RAIZ, 'generar.js'), '--comprobar'], { encoding: 'utf8' });
  assert.equal(r.status, 0, r.stderr);
});

test('generar.js falla con código 2 ante un argumento que no conoce, sin escribir nada', () => {
  const antes = fs.statSync(path.join(RAIZ, 'datos', 'vectores.json')).mtimeMs;
  const r = spawnSync(process.execPath, [path.join(RAIZ, 'generar.js'), '--comprobr'], { encoding: 'utf8' });
  assert.equal(r.status, 2);
  assert.match(r.stderr, /Argumento desconocido/);
  assert.equal(fs.statSync(path.join(RAIZ, 'datos', 'vectores.json')).mtimeMs, antes);
});
