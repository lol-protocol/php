'use strict';

// VisualNotas.dibujarParticulas (visual-notas.js) emite partículas con cada nota, un anillo con el bombo,
// las mueve y las dibuja. Solo corre en el navegador, así que se carga en un contexto aislado con un lienzo
// falso que anota cada llamada y cada propiedad que se escribe, y un azar fijo (Math.random). Se dibujan
// varios cuadros con notas de todas las voces, y un hash resume lo anotado. Si se reordena el código y el
// hash no cambia, la visualización dibuja lo mismo. Si cambias a propósito cómo se ve, el hash cambia:
// actualízalo.

const test = require('node:test');
const assert = require('node:assert/strict');
const crypto = require('node:crypto');
const { cargar } = require('./ayudas/modulos.js');
const VP = require('../js/visual-puro.js');
const Comun = require('../js/comun.js');

function lienzoFalso(registro) {
  const num = (v) => (typeof v === 'number' ? Math.round(v * 1000) / 1000 : v);
  const nodo = (nombre) => new Proxy({}, {
    get(_, k) {
      if (k === 'addColorStop') return (...a) => registro.push(nombre + '.addColorStop(' + a.map(num).join(',') + ')');
      return (...a) => { registro.push(nombre + '.' + String(k) + '(' + a.map(num).join(',') + ')'); return nodo(nombre + '>' + String(k)); };
    },
    set(_, k, v) { registro.push(nombre + '.' + String(k) + '=' + (typeof v === 'object' ? '[objeto]' : num(v))); return true; },
  });
  return nodo('c');
}

function trazar() {
  const registro = [];
  let semilla = 12345;
  const azar = () => { semilla = (Math.imul(semilla, 1103515245) + 12345) >>> 0; return semilla / 4294967296; };
  const ventana = { Comun: Comun, VisualPuro: VP, Math: Object.assign(Object.create(Math), { random: azar }) };
  cargar(ventana, ['visual-notas']);
  const metodos = ventana.VisualNotas.metodos;

  let ahora = 10;
  const yo = {
    lienzo: () => ({ c: lienzoFalso(registro), W: 1280, H: 720 }),
    motor: { ctx: { get currentTime() { return ahora; } } },
    pasoDeTiempo: () => 0.05,
    particulas: VP.crearParticulas(400),
    movimientoReducido: false,
    matiz: 200,
    deriva: 30,
    pulso: 0,
    desvanecer: (a) => registro.push('desvanecer(' + a + ')'),
    notas: [],
  };
  const nota = (voz, nombre, t, extra) => Object.assign({ voz: voz, nota: nombre, t: t, vel: 100, dur: 0.6, canal: voz === 'bateria' ? 9 : 0, emitida: false }, extra);
  const cuadro = (etiqueta) => { registro.push('=== ' + etiqueta); metodos.dibujarParticulas.call(yo); ahora += 0.05; };

  yo.notas.push(nota('melodia', 72, 10), nota('bajo', 40, 10), nota('acordes', 60, 10.04), nota('bateria', 36, 10), nota('melodia', 70, 5), nota('arpegio', 65, 11));
  cuadro('notas de todas las voces (y una vieja que no suena)');
  yo.pulso = 0.95;
  cuadro('bombo');
  yo.pulso = 0;
  yo.movimientoReducido = true;
  yo.notas.push(nota('contra', 80, ahora), nota('bateria', 38, ahora, { vel: 20 }));
  cuadro('movimiento reducido');
  yo.movimientoReducido = false;
  for (let i = 0; i < 1100; i++) yo.notas.push(nota('melodia', 60 + (i % 20), 500, { emitida: true }));
  cuadro('muchas notas viejas: se recorta la lista');
  registro.push('notas=' + yo.notas.length);
  for (let i = 0; i < 6; i++) cuadro('cuadro ' + i);
  return registro;
}

const resumen = (registro) => crypto.createHash('sha256').update(registro.join('\n')).digest('hex').slice(0, 16);

test('las partículas de las notas no cambian (hash de referencia)', () => {
  const a = trazar();
  assert.equal(resumen(trazar()), resumen(a), 'dos pasadas iguales dan el mismo registro');
  assert.ok(a.length > 200, 'el registro es muy corto: ' + a.length);
  assert.equal(resumen(a), 'c09784fea1b11365');
});

test('dibuja con la mezcla aditiva y la deja como estaba, y recorta la lista de notas viejas', () => {
  const r = trazar().join('\n');
  assert.match(r, /c\.globalCompositeOperation=lighter/);
  assert.match(r, /c\.globalCompositeOperation=source-over/);
  assert.match(r, /c\.createRadialGradient\(/);
  assert.match(r, /notas=\d+/);
  assert.ok(Number(/notas=(\d+)/.exec(r)[1]) <= 700, 'se recortó la lista');
});
