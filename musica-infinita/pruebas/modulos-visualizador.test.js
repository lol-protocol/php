'use strict';

// visualizador.js se partió en módulos por tema (solo navegador, sin require). Se cargan en un
// contexto aislado, en el orden de index.html, y se comprueba que la clase quede con todos los
// métodos de siempre y que cada módulo traiga los suyos.

const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const ORDEN = [
  'utilidades', 'visual-puro-ajustes', 'visual-puro-particulas', 'visual-puro-notas', 'visual-puro-forma3d', 'visual-puro-espectro', 'visual-puro', 'visual-analizador', 'visual-notas', 'visual-radial', 'visual-3d',
  'visual-milkdrop', 'visual-shaders', 'visual-milkdrop-gl', 'visualizador',
];

const METODOS = {
  VisualAnalizador: ['dibujarEspectro', 'dibujarOndaSobre', 'dibujarOsciloscopio', 'dibujarCascada'],
  VisualNotas: ['dibujarNotas', 'dibujarParticulas'],
  VisualRadial: ['barrasSuaves', 'dibujarCircular', 'dibujarKaleidoscopio'],
  Visual3d: ['dibujarLissajous3d', 'dibujarTunel'],
  VisualMilkdrop: ['dibujarMilkdrop2d', 'interpolarPreset', 'armarOnda'],
  VisualMilkdropGl: ['iniciarGl', 'crearTexturas', 'cuadrado', 'dibujarGl'],
};

function cargar() {
  const raiz = { performance: { now: () => 0 } };
  raiz.globalThis = raiz;
  const contexto = vm.createContext(raiz);
  for (const nombre of ORDEN) {
    const archivo = path.join(__dirname, '..', 'js', nombre + '.js');
    // sin filename a propósito: así la cobertura no cuenta estos archivos de navegador
    vm.runInContext(fs.readFileSync(archivo, 'utf8'), contexto);
  }
  return raiz;
}

test('cada módulo del visualizador trae los métodos de su tema', () => {
  const raiz = cargar();
  for (const [global, nombres] of Object.entries(METODOS)) {
    assert.deepEqual(Object.keys(raiz[global].metodos).sort(), nombres.slice().sort(), global);
  }
});

test('Visualizador conserva todos los métodos de dibujo y los modos siguen dibujando', () => {
  const raiz = cargar();
  const proto = raiz.Visualizador.prototype;
  for (const nombres of Object.values(METODOS)) {
    for (const n of nombres) assert.equal(typeof proto[n], 'function', n);
  }
  for (const n of ['dibujar', 'ponerModo', 'siguientePreset', 'leerAudio', 'iniciar', 'detener']) {
    assert.equal(typeof proto[n], 'function', n);
  }
});

test('visual-shaders exporta los programas y el compilador', () => {
  const { VisualShaders: S } = cargar();
  assert.deepEqual(Object.keys(S).sort(), ['FS_LINEA', 'FS_PANTALLA', 'FS_WARP', 'VS', 'VS_LINEA', 'compilar']);
  assert.equal(typeof S.compilar, 'function');
});
