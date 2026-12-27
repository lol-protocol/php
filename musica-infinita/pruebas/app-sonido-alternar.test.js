'use strict';

// AppMusica.alternar (app-sonido.js) pausa o reanuda la música. Solo corre en el navegador, así que se carga
// en un contexto aislado con un audio falso. Dos pulsaciones seguidas (el botón dos veces, o la barra
// espaciadora que se repite) se atienden una tras otra: reproducir y luego pausar deja la música en pausa.

const test = require('node:test');
const assert = require('node:assert/strict');
const { cargar } = require('./ayudas/modulos.js');

function entorno() {
  const llamadas = [];
  const ctx = {
    state: 'suspended',
    suspend: async () => { llamadas.push('suspend'); await Promise.resolve(); ctx.state = 'suspended'; },
    resume: async () => { llamadas.push('resume'); await Promise.resolve(); ctx.state = 'running'; },
  };
  const estado = { ctx: ctx, tocando: false };
  const boton = { textContent: '' };
  const ventana = {
    AppMusica: { $: () => boton, estado: estado },
    Teoria: {}, Generador: {}, Sintetizador: {}, Visualizador: {}, Planificador: {},
    navigator: {},
  };
  cargar(ventana, ['app-sonido']);
  return { alternar: ventana.AppMusica.alternar, estado: estado, boton: boton, llamadas: llamadas };
}

test('una pulsación reanuda y la siguiente pausa', async () => {
  const e = entorno();
  await e.alternar();
  assert.equal(e.estado.tocando, true);
  assert.equal(e.boton.textContent, '⏸');
  await e.alternar();
  assert.equal(e.estado.tocando, false);
  assert.equal(e.boton.textContent, '▶');
});

test('dos pulsaciones a la vez se atienden una tras otra: reanudar y luego pausar', async () => {
  const e = entorno();
  const a = e.alternar();
  const b = e.alternar();
  await Promise.all([a, b]);
  assert.deepEqual(e.llamadas, ['resume', 'suspend']);
  assert.equal(e.estado.tocando, false);
});

test('si una pulsación falla, la siguiente se atiende igual', async () => {
  const e = entorno();
  e.estado.ctx.resume = async () => { throw new Error('el audio no arranca'); };
  await assert.rejects(e.alternar(), /no arranca/);
  e.estado.ctx.resume = async () => { e.llamadas.push('resume'); };
  await e.alternar();
  assert.equal(e.estado.tocando, true);
});
