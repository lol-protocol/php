'use strict';

// VisualMilkdropGl.dibujarGl (visual-milkdrop-gl.js) dibuja un cuadro de la MilkDrop: deforma el cuadro
// anterior, dibuja la onda encima y lo pasa a la pantalla. Solo corre en el navegador, así que se carga en
// un contexto aislado con un WebGL falso que anota cada llamada (y cada constante que se lee). Se dibujan
// cuadros con cada color de onda y cada forma, con el cambio automático de ajuste y con el contexto
// perdido, y un hash resume lo anotado. Si se reordena el código y el hash no cambia, el cuadro se
// dibuja igual. Si cambias a propósito cómo se ve, el hash cambia: actualízalo.

const test = require('node:test');
const assert = require('node:assert/strict');
const crypto = require('node:crypto');
const { cargar } = require('./ayudas/modulos.js');

function glFalso(registro, perdido) {
  let id = 0;
  const num = (v) => (typeof v === 'number' ? Math.round(v * 1e4) / 1e4 : typeof v === 'string' ? v : v && v.etiqueta ? v.etiqueta : v && v.length !== undefined ? '[' + v.length + ']' : v);
  return new Proxy({}, {
    get(_, k) {
      if (k === 'isContextLost') return () => perdido.valor;
      if (/^[A-Z0-9_]+$/.test(String(k))) return 'gl.' + String(k);
      return (...a) => {
        registro.push(String(k) + '(' + a.map(num).join(',') + ')');
        if (k === 'getAttribLocation') return 3 + (id++ % 2);
        return undefined;
      };
    },
  });
}

function trazar() {
  const registro = [];
  const perdido = { valor: false };
  const ventana = { VisualShaders: { VS: 'vs', FS_WARP: 'fw', VS_LINEA: 'vl', FS_LINEA: 'fl', FS_PANTALLA: 'fp', compilar: () => ({}) }, performance: { now: () => reloj } };
  let reloj = 5000;
  cargar(ventana, ['visual-milkdrop-gl']);
  const metodos = ventana.VisualMilkdropGl.metodos;

  const programa = (nombre) => ({ p: { etiqueta: 'prog:' + nombre }, u: new Proxy({}, { get: (_, k) => ({ etiqueta: nombre + '.' + String(k) }) }) });
  const preset = { zoom: 1.02, rot: 0.01, warp: 0.5, warpFrec: 3, decay: 0.95, tono: 0.1, caleido: 0, brillo: 1.1, onda: 0 };
  const yo = {
    gl: glFalso(registro, perdido),
    canvas: { width: 1280, height: 720 },
    t0: 1000,
    fijo: true,
    cambioPreset: 0,
    movimientoReducido: false,
    siguientePreset: () => registro.push('siguientePreset()'),
    interpolarPreset: () => preset,
    texs: [{ fb: { etiqueta: 'fb0' }, tex: { etiqueta: 'tex0' }, w: 640, h: 360 }, { fb: { etiqueta: 'fb1' }, tex: { etiqueta: 'tex1' }, w: 640, h: 360 }],
    actual: 0,
    pWarp: programa('warp'),
    pLinea: programa('linea'),
    pPantalla: programa('pantalla'),
    quad: { etiqueta: 'quad' },
    bufLinea: { etiqueta: 'bufLinea' },
    datosLinea: new Float32Array(300),
    matiz: 10,
    deriva: 0,
    pulso: 0.2,
    energia: 0.4,
    armarOnda: (forma, t) => { registro.push('armarOnda(' + forma + ',' + Math.round(t * 1000) / 1000 + ')'); return 40 + forma; },
    cuadrado: function (prog) { return metodos.cuadrado.call(this, prog); },
  };
  const cuadro = (etiqueta) => { registro.push('=== ' + etiqueta); metodos.dibujarGl.call(yo); reloj += 16; };

  // un cuadro por cada tramo del color de la onda y cada forma
  for (const [i, matiz] of [0, 70, 130, 190, 250, 310].entries()) {
    yo.matiz = matiz;
    preset.onda = i;
    cuadro('matiz ' + matiz + ' onda ' + i);
  }
  preset.onda = 5.6; // se redondea y se envuelve
  yo.deriva = 40;
  cuadro('onda redondeada con deriva');
  yo.fijo = false;
  yo.cambioPreset = 0;
  reloj = 40000;
  cuadro('cambio automático de ajuste (30 s)');
  yo.cambioPreset = reloj - 1000;
  cuadro('sin cambio todavía');
  yo.movimientoReducido = true;
  yo.cambioPreset = reloj - 40000;
  cuadro('con movimiento reducido: 60 s, aún no cambia');
  yo.energia = 0;
  cuadro('sin energía');
  perdido.valor = true;
  cuadro('contexto perdido: no dibuja');
  registro.push('actual=' + yo.actual);
  return registro;
}

const resumen = (registro) => crypto.createHash('sha256').update(registro.join('\n')).digest('hex').slice(0, 16);

test('el cuadro de la MilkDrop en WebGL no cambia (hash de referencia)', () => {
  const a = trazar();
  assert.equal(resumen(trazar()), resumen(a), 'dos pasadas iguales dan el mismo registro');
  assert.ok(a.length > 150, 'el registro es muy corto: ' + a.length);
  assert.equal(resumen(a), 'b05043c968bc6822');
});

test('cada cuadro deforma, dibuja la onda y va a la pantalla; un contexto perdido no dibuja', () => {
  const r = trazar().join('\n');
  // la pantalla es el framebuffer nulo (se anota vacío)
  assert.match(r, /bindFramebuffer\(gl\.FRAMEBUFFER,fb1\)[\s\S]*drawArrays\(gl\.LINE_STRIP,0,4\d\)[\s\S]*bindFramebuffer\(gl\.FRAMEBUFFER,\)/);
  assert.match(r, /siguientePreset\(\)/);
  assert.match(r, /=== contexto perdido: no dibuja\nactual=\d$/);
});
