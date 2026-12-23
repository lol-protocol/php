'use strict';

// generador-arreglo.js convierte un material en los eventos de las voces (melodía, acordes, bajo, arpegio,
// contramelodía y batería). Aquí se genera música con cada estilo, con dos semillas, con y sin
// humanización y con compases de 3/4, y un hash resume la lista completa de eventos, con todos sus
// campos. Si se reordena el código de `realizar` y el hash no cambia, la música es exactamente la
// misma. Si cambias a propósito qué suena, el hash cambia: actualízalo y sube `Generador.VERSION`.

const test = require('node:test');
const assert = require('node:assert/strict');
const crypto = require('node:crypto');
const M = require('../js/midi.js');
const A = require('../js/analisis.js');
const E = require('../js/ejemplos.js');
const G = require('../js/generador.js');

const CANCIONES = E.EJEMPLOS.map((ej) => A.analizar(M.leer(E.aMidi(ej)), ej.nombre));

function eventos(estilo, semilla, humanizar) {
  const g = new G.Generador({ canciones: CANCIONES, semilla: semilla, estilo: estilo, humanizar: humanizar, cambiosCompas: 0.5, contra: 0.7 });
  return g.eventosHasta(150);
}

test('la música de cada estilo no cambia (hash de referencia de todos los eventos)', () => {
  const h = crypto.createHash('sha256');
  let total = 0;
  let enTres = 0;
  for (const estilo of Object.keys(G.ESTILOS)) {
    for (const semilla of ['a-1', 'b-2']) {
      for (const humanizar of [true, false]) {
        const evs = eventos(estilo, semilla, humanizar);
        total += evs.length;
        enTres += evs.filter((e) => e.tipo === 'info' && e.compas === '3/4').length;
        h.update(estilo + '/' + semilla + '/' + humanizar + '\n' + JSON.stringify(evs) + '\n');
      }
    }
  }
  assert.ok(total > 20000, 'pocos eventos: ' + total);
  assert.ok(enTres > 10, 'hace falta música en 3/4: ' + enTres);
  assert.equal(h.digest('hex').slice(0, 16), '71ee90cd76ea36e1');
});

test('cada estilo usa sus voces y el platillo abre la primera sección', () => {
  const evs = eventos('rock', 'voces', false);
  const voces = new Set(evs.filter((e) => e.tipo !== 'info').map((e) => e.voz));
  for (const v of ['melodia', 'acordes', 'bajo', 'bateria']) assert.ok(voces.has(v), 'falta la voz ' + v);
  assert.ok(evs.some((e) => e.voz === 'bateria' && e.nota === 49), 'el platillo de la primera sección');
});
