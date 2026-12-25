// Poses nuevas: mano sobre el pecho, manos juntas, brazos cruzados y las poses por edad.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { generarPersona, renderizar, PRENDAS } from '../../src/index.js';
import { brazoLado, BRAZOS_LIBRES, MANOS, medidas, poseAleatoria, SALUDOS_ESTILO } from '../../src/figura/cuerpo/cuerpo.js';
import { crearAzar } from '../../src/nucleo/azar.js';
import { puntosDeRuta } from '../ayuda.js';
import { validarOpciones } from '../../src/generador/validacion.js';

const media = (xs) => xs.reduce((a, b) => a + b, 0) / xs.length;

test('manos juntas y brazos cruzados ocupan los dos brazos cuando no hay saludo', () => {
  for (const manos of ['juntas', 'cruzados']) {
    const p = generarPersona({ semilla: 3, saludo: 'ninguno', pose: { manos } });
    const M = medidas({ ...p.cuerpo, saludo: null });
    assert.deepEqual([M.brazos[1].tipo, M.brazos[-1].tipo], manos === 'juntas' ? ['juntas', 'juntas'] : ['cruzado', 'cruzado']);
    assert.match(renderizar(p), /data-brazos-frente/);
  }
});

test('con saludo, pose.manos se ignora y el brazo del saludo sigue levantado', () => {
  const p = generarPersona({ semilla: 3, saludo: 'derecha', pose: { manos: 'juntas' } });
  const svg = renderizar(p);
  assert.match(svg, /data-saludo="derecha"/);
  assert.doesNotMatch(svg, /data-brazos-frente/);
});

test('la mano sobre el pecho va en el brazo libre, y el otro puede saludar', () => {
  const p = generarPersona({ semilla: 3, saludo: 'derecha', pose: { brazoLibre: 'pecho' } });
  const M = medidas(p.cuerpo);
  assert.equal(M.brazos[1].tipo, 'pecho');
  assert.equal(M.brazos[-1].tipo, 'saludo');
  const svg = renderizar(p);
  assert.match(svg, /data-brazos-frente/);
  assert.match(svg, /data-saludo="derecha"/);
});

test('valores de pose no válidos lanzan error con la lista', () => {
  assert.throws(() => generarPersona({ pose: { manos: 'rezando' } }), /pose\.manos.*juntas, plegaria, cruzados, jarras, espalda/);
  assert.throws(() => generarPersona({ pose: { brazoLibre: 'cabeza' } }), /pose\.brazoLibre.*pecho/);
  assert.throws(() => generarPersona({ pose: 'bailando' }), /Pose no válid/);
});

test('toda prenda, con cada pose de brazos al frente, se dibuja sin NaN y dentro del lienzo', () => {
  const poses = [{ manos: 'juntas' }, { manos: 'plegaria' }, { manos: 'cruzados' }, { manos: 'jarras' }, { manos: 'espalda' }, { manos: 'muneca' }, { manos: 'pecho' }, { manos: 'abiertas' }, { manos: 'pensativo' }, { brazoLibre: 'menton' }, { brazoLibre: 'visera' }, { brazoLibre: 'extendido' }, { brazoLibre: 'pecho' }, { brazoLibre: 'espalda' }, { saludoEstilo: 'alto' }, { saludoEstilo: 'bajo' }];
  for (const pr of PRENDAS) {
    for (const pose of poses) {
      const p = generarPersona({ semilla: 7, sexo: pr.id.length % 2 ? 'f' : 'm', edad: 35, vestir: [pr.id], saludo: 'ninguno', pose });
      const svg = renderizar(p, { detalle: 'minimo' });
      assert.ok(!/NaN|undefined|Infinity/.test(svg), `${pr.id} ${JSON.stringify(pose)}`);
      for (const m of svg.matchAll(/ d="([^"]+)"/g)) for (const [x, y] of puntosDeRuta(m[1])) assert.ok(x > -80 && x < 680 && y > -100 && y < 1080, `${pr.id}: (${x}, ${y})`);
    }
  }
});

test('poses por edad: el niño abre más los pies y casi nunca carga el peso en una pierna; el mayor, al revés', () => {
  const muestra = (perfil) => Array.from({ length: 300 }, (_, i) => poseAleatoria(crearAzar(`edad:${perfil}:${i}`), 1, perfil));
  const ninos = muestra('infantil'), mayores = muestra('mayor');
  assert.ok(media(ninos.map((p) => p.abre)) > media(mayores.map((p) => p.abre)) + 0.3);
  assert.ok(ninos.filter((p) => p.carga === 0).length > 300 * 0.6);
  assert.ok(mayores.filter((p) => p.carga === 0).length < 300 * 0.25);
  assert.ok(mayores.some((p) => p.brazoLibre === 'pecho'));
  assert.ok(ninos.every((p) => p.brazoLibre !== 'pecho'));
});

test('pose "segun-edad" elige la pose infantil, la de mayor o la casual de siempre; sin ella la pose no cambia', () => {
  const abre = (opc) => generarPersona({ semilla: 9, ...opc }).cuerpo.pose.abre;
  assert.equal(abre({ edad: 8, pose: 'segun-edad' }), abre({ edad: 8, pose: 'infantil' }));
  assert.equal(abre({ edad: 80, pose: 'segun-edad' }), abre({ edad: 80, pose: 'mayor' }));
  assert.equal(abre({ edad: 30, pose: 'segun-edad' }), abre({ edad: 30 }));
});

test('manos en jarras y en plegaria ocupan los dos brazos cuando no hay saludo', () => {
  for (const [manos, tipo] of [['jarras', 'cintura'], ['plegaria', 'juntas']]) {
    const p = generarPersona({ semilla: 3, saludo: 'ninguno', pose: { manos } });
    const M = medidas({ ...p.cuerpo, saludo: null });
    assert.deepEqual([M.brazos[1].tipo, M.brazos[-1].tipo], [tipo, tipo], manos);
  }
  // Con saludo, el brazo que saluda sigue levantado.
  const conSaludo = generarPersona({ semilla: 3, saludo: 'derecha', pose: { manos: 'jarras' } });
  assert.equal(medidas(conSaludo.cuerpo).brazos[-1].tipo, 'saludo');
  // La plegaria junta las manos más arriba que las manos juntas.
  const y = (manos) => medidas({ ...generarPersona({ semilla: 3, saludo: 'ninguno', pose: { manos } }).cuerpo, saludo: null }).brazos[1].linea.at(-1)[1];
  assert.ok(y('plegaria') < y('juntas'), 'la plegaria va a la altura del pecho');
});

test('los estilos de saludo levantan la mano a distinta altura y un valor explícito manda sobre el estilo', () => {
  const alturaMano = (pose) => { const p = generarPersona({ semilla: 3, saludo: 'derecha', pose }); return medidas(p.cuerpo).brazos[-1].linea.at(-1)[1]; };
  const alto = alturaMano({ saludoEstilo: 'alto' }), medio = alturaMano({ saludoEstilo: 'medio' }), bajo = alturaMano({ saludoEstilo: 'bajo' });
  assert.ok(alto < medio && medio < bajo, `alto ${alto} < medio ${medio} < bajo ${bajo}`);
  for (const [nombre, v] of Object.entries(SALUDOS_ESTILO)) assert.equal(generarPersona({ semilla: 3, pose: { saludoEstilo: nombre } }).cuerpo.pose.saludo.codo, v.codo, nombre);
  assert.equal(generarPersona({ semilla: 3, pose: { saludoEstilo: 'alto', saludo: { codo: 40 } } }).cuerpo.pose.saludo.codo, 40);
  assert.throws(() => generarPersona({ pose: { saludoEstilo: 'frenetico' } }), /pose\.saludoEstilo.*alto, medio, bajo, inclinado/);
  assert.throws(() => generarPersona({ pose: { manos: 'rezando' } }), /pose\.manos.*juntas, plegaria, cruzados, jarras, espalda/);
});

test('saludo «ambas» levanta las dos manos, también con capa, y la figura sigue siendo XML válido', () => {
  for (const conCapa of [false, true]) {
    const p = generarPersona({ semilla: 3, saludo: 'ambas', ...(conCapa ? { atuendo: 'roma-senador' } : {}) });
    const M = medidas({ ...p.cuerpo, saludo: 'ambas' });
    assert.deepEqual(M.saludoLados, [-1, 1]);
    assert.equal(M.brazos[1].tipo, 'saludo');
    assert.equal(M.brazos[-1].tipo, 'saludo');
    const svg = renderizar(p);
    assert.equal((svg.match(/data-saludo=/g) ?? []).length, 2);
    assert.match(svg, /data-saludo="derecha"/);
    assert.match(svg, /data-saludo="izquierda"/);
  }
});

test('saludo «ambas» ignora pose.manos y lo acepta la validación y la CLI', () => {
  const p = generarPersona({ semilla: 3, saludo: 'ambas', pose: { manos: 'juntas' } });
  const M = medidas({ ...p.cuerpo, saludo: 'ambas' });
  assert.equal(M.brazos[1].tipo, 'saludo');
  assert.doesNotThrow(() => validarOpciones({ saludo: 'ambas' }));
});

test('manos a la espalda ocupan los dos brazos y no dibujan mano; con saludo, el brazo que saluda sigue levantado', () => {
  const p = generarPersona({ semilla: 3, saludo: 'ninguno', pose: { manos: 'espalda' } });
  const M = medidas({ ...p.cuerpo, saludo: null });
  assert.deepEqual([M.brazos[1].tipo, M.brazos[-1].tipo], ['espalda', 'espalda']);
  const conSaludo = generarPersona({ semilla: 3, saludo: 'derecha', pose: { manos: 'espalda' } });
  assert.equal(medidas(conSaludo.cuerpo).brazos[-1].tipo, 'saludo');
  assert.ok(renderizar(p).startsWith('<svg'));
});

test('brazo libre a la espalda: solo ese brazo se esconde y el que saluda sigue levantado', () => {
  const p = generarPersona({ semilla: 3, saludo: 'derecha', pose: { brazoLibre: 'espalda' } });
  const M = medidas(p.cuerpo);
  assert.deepEqual([M.brazos[-1].tipo, M.brazos[1].tipo], ['saludo', 'espalda']);
  assert.ok(renderizar(p).startsWith('<svg'));
});

const conPose = (pose, extra = {}) => generarPersona({ semilla: 3, saludo: 'ninguno', pose, ...extra });
const tipos = (p, vista) => { const M = medidas({ ...p.cuerpo, vista }); return [M.brazos[1].tipo, M.brazos[-1].tipo]; };

test('los gestos nuevos ponen cada brazo en su sitio', () => {
  const esperado = { muneca: ['juntas', 'juntas'], pecho: ['pecho', 'pecho'], abiertas: ['extendido', 'extendido'], pensativo: ['menton', 'cruzado'] };
  for (const [manos, t] of Object.entries(esperado)) assert.deepEqual(tipos(conPose({ manos })), t, manos);
  for (const brazoLibre of ['menton', 'visera', 'extendido']) {
    assert.deepEqual(tipos(conPose({ brazoLibre })), [brazoLibre, 'caido']);
    assert.deepEqual(tipos(conPose({ brazoLibre }, { saludo: 'izquierda' })), ['saludo', brazoLibre], 'el otro brazo saluda');
  }
});

test('la mano llega al mentón y a la frente a cualquier edad, y sigue a la cabeza inclinada', () => {
  for (const edad of [2, 6, 12, 30, 80]) for (const cabeza of [-7, 0, 7]) for (const saludo of ['derecha', 'izquierda']) {
    const muneca = (brazoLibre) => { const M = medidas(conPose({ brazoLibre, cabeza }, { edad, saludo }).cuerpo); return { M, W: brazoLado(M, -M.saludoLado).linea.at(-1) }; };
    const { M, W } = muneca('menton'), alto = M.y.menton - M.y.cabeza;
    assert.ok(Math.abs(W[1] - M.y.menton) < alto * 0.4 && Math.abs(W[0] - M.cx) < alto * 0.5, `mentón, ${edad} años, ${cabeza}°`);
    const V = muneca('visera').W;
    assert.ok(V[1] > M.y.cabeza && V[1] < M.y.cabeza + alto * 0.55, `visera, ${edad} años, ${cabeza}°`);
  }
  const x = (cabeza) => brazoLado(medidas(conPose({ brazoLibre: 'visera', cabeza }).cuerpo), 1).linea.at(-1)[0];
  assert.ok(x(-7) < x(0) && x(0) < x(7), 'la mano gira con la cabeza');
});

test('la mano en el mentón o de visera se dibuja encima de la cabeza; por detrás, no', () => {
  for (const brazoLibre of ['menton', 'visera']) {
    assert.match(renderizar(conPose({ brazoLibre })), /data-mano-cabeza/);
    assert.doesNotMatch(renderizar(conPose({ brazoLibre }), { vista: 'espalda' }), /data-mano-cabeza/);
  }
});

test('de espalda no se ven las manos que están delante del cuerpo, y las que están a la espalda sí', () => {
  for (const pose of [{ manos: 'juntas' }, { manos: 'plegaria' }, { manos: 'cruzados' }, { manos: 'muneca' }, { manos: 'pecho' }, { manos: 'pensativo' }, { brazoLibre: 'pecho' }, { brazoLibre: 'menton' }]) {
    assert.match(renderizar(conPose(pose)), /data-brazos-frente|data-mano-cabeza/, JSON.stringify(pose));
    assert.doesNotMatch(renderizar(conPose(pose), { vista: 'espalda' }), /data-brazos-frente|data-mano-cabeza/, JSON.stringify(pose));
  }
  assert.doesNotMatch(renderizar(conPose({ manos: 'espalda' })), /data-brazos-frente/);
  assert.match(renderizar(conPose({ manos: 'espalda' }), { vista: 'espalda' }), /data-brazos-frente/);
});

test('los gestos de los tipos, la ayuda, la galería y el README son los que acepta el generador', () => {
  const leer = (f) => readFileSync(new URL(`../../${f}`, import.meta.url), 'utf8');
  const tiposTs = leer('src/index.d.ts'), ayuda = leer('bin/generar.js'), galeria = leer('galeria.html'), readme = leer('README.md');
  for (const [clave, selector, valores] of [['brazoLibre', 'brazo-libre', BRAZOS_LIBRES], ['manos', 'manos', MANOS]]) {
    assert.ok(tiposTs.includes(`${clave}?: ${valores.map((v) => `'${v}'`).join(' | ')};`), `tipos: ${clave}`);
    assert.ok(ayuda.includes(`--${selector} ${valores.join('|')} `), `ayuda: ${selector}`);
    assert.ok(readme.includes(`${clave}: ${valores.map((v) => `'${v}'`).join('\\|')} `), `README: ${clave}`);
    const opciones = [...galeria.match(new RegExp(`<select id="${selector}">(.*?)</select>`))[1].matchAll(/value="([^"]+)"/g)].map((m) => m[1]);
    assert.deepEqual(opciones, valores, `galería: ${selector}`);
  }
});
