'use strict';

// iniciarInterfaz (app-interfaz.js) engancha los controles, el teclado, el arrastre de archivos y
// los controles del sistema. Solo corre en el navegador, así que aquí se carga en un contexto
// aislado con un DOM falso (pruebas/ayudas/dom-falso.js) y espías en lugar del resto de la
// aplicación: se anota todo lo que escribe en cada elemento y todo lo que pide a los demás
// módulos, luego se disparan todos los escuchas (con y sin generador, visualizador y motor) y un
// hash resume el registro. Si se reordena el código y el hash no cambia, la interfaz hace lo mismo.
// Si cambias a propósito cómo se comporta la interfaz, el hash cambia: actualízalo.

const test = require('node:test');
const assert = require('node:assert/strict');
const crypto = require('node:crypto');
const { cargar } = require('./ayudas/modulos.js');
const DomFalso = require('./ayudas/dom-falso.js');
const Saneado = require('../js/sesiones-saneado.js');

const ESCENARIOS = {
  inicial: { estilo: 'auto', movimientoReducido: null, autoVisual: true, semilla: '', bits: '16', reducidoDelSistema: false },
  guardado: { estilo: 'b', movimientoReducido: true, autoVisual: false, semilla: 'abc', bits: '24', reducidoDelSistema: true },
};

// lo que escribe la persona en cada control antes de que se dispare su evento
const ESCRITO = { estilo: { value: 'a' }, 'modo-visual': { value: 'y' }, 'movimiento-reducido': { checked: true }, 'auto-visual': { checked: false }, semilla: { value: 'nueva' }, 'bits-grabacion': { value: '24' } };

const FUNCIONES = [
  'alternar', 'siguienteSeccion', 'pantallaCompleta', 'quitarSoundFont', 'marcarTodas', 'cargarArchivos', 'cambiarVisual', 'avisar',
  'ocultarPanel', 'alternarSilencio', 'cambiarVolumen', 'reiniciarConSemilla', 'semillaActual', 'menosMovimiento', 'iniciarAudio',
  'crearGenerador', 'descargar', 'cargarBiblioteca', 'guardarApagados', 'pintarLista', 'actualizarGenerador', 'configuracionActual',
  'aplicarConfiguracion', 'tocarMidi', 'volverAInfinito', 'ajustesApp', 'aplicarAjustesApp', 'agregarMidiImportado',
];

function trazar(nombreEscenario) {
  const esc = ESCENARIOS[nombreEscenario];
  const dom = DomFalso.crear();
  const r = dom.registro;
  const guardados = [];
  const controlesSistema = [];
  const ventana = Object.assign({
    document: dom.documento,
    navigator: { mediaSession: { setActionHandler: function (a, fn) { r.push('mediaSession(' + a + ')'); controlesSistema.push({ evento: a, fn: fn }); } } },
    Generador: { ESTILOS: { a: { nombre: 'Alfa' }, b: { nombre: 'Beta' } } },
    Visualizador: { MODOS: ['x', 'y'], NOMBRES_MODOS: { x: 'Equis', y: 'Ye' } },
    SesionesSaneado: Saneado,
    Almacen: {
      cargarAjustes: function (a) { Object.assign(a, { estilo: esc.estilo, movimientoReducido: esc.movimientoReducido, autoVisual: esc.autoVisual, semilla: esc.semilla, bits: esc.bits }); },
      guardarAjustes: function (a) { guardados.push(JSON.stringify(a)); r.push('guardarAjustes ' + JSON.stringify(a)); },
      cargarPistas: function () { r.push('cargarPistas'); return { p: 1 }; },
    },
  }, dom.temporizadoresFalsos());
  // window.addEventListener / matchMedia: los escuchas de la ventana
  const escuchasVentana = [];
  ventana.addEventListener = function (evento, fn, opciones) {
    r.push('window.addEventListener(' + evento + (opciones ? ',' + JSON.stringify(opciones) : '') + ')');
    escuchasVentana.push({ donde: 'window', evento: evento, fn: fn });
  };
  ventana.matchMedia = function (q) {
    r.push('matchMedia(' + q + ')');
    return { addEventListener: function (evento, fn) { r.push('matchMedia.addEventListener(' + evento + ')'); escuchasVentana.push({ donde: 'matchMedia', evento: evento, fn: fn }); } };
  };

  // las funciones que la interfaz pide a los demás módulos de la aplicación, como espías
  cargar(ventana, ['app-estado']);
  const App = ventana.AppMusica;
  const nombreDe = new Map();
  for (const f of FUNCIONES) {
    App[f] = function () {
      r.push('App.' + f + '(' + Array.from(arguments).map(function (a) { return dom.texto(a); }).join(',') + ')');
      if (f === 'menosMovimiento') return esc.reducidoDelSistema;
      if (f === 'semillaActual') return 'semilla-actual';
      return undefined;
    };
    nombreDe.set(App[f], 'App.' + f);
  }
  App.ATAJOS = 'ATAJOS';
  App.enlazarRango = function (id, clave, alCambiar, formato) {
    r.push('enlazarRango(' + id + ',' + clave + ',' + (formato ? formato(0.5) : '-') + ')');
    // lo que hace cada rango al cambiar, con y sin las piezas que dependen de él
    const e = App.estado;
    const antes = [e.gen, e.motor, e.silenciado];
    for (const [gen, motor] of [[null, null], [{ configurar: function (o) { r.push('gen.configurar ' + JSON.stringify(o)); } }, { ponerVolumen: function (v) { r.push('motor.ponerVolumen ' + v); }, ponerReverb: function (v) { r.push('motor.ponerReverb ' + v); } }]]) {
      e.gen = gen;
      e.motor = motor;
      e.silenciado = true;
      alCambiar(0.5);
      r.push('silenciado=' + e.silenciado);
    }
    [e.gen, e.motor, e.silenciado] = antes;
  };

  const exportador = {
    alternarGrabacion: function () { r.push('exportador.alternarGrabacion'); },
    exportar: function () { r.push('exportador.exportar'); },
    exportarAudio: function () { r.push('exportador.exportarAudio'); },
  };
  ventana.Exportador = {
    crear: function (o) {
      r.push('Exportador.crear ' + Object.keys(o).sort().map(function (k) {
        return k + '=' + (k === 'estado' ? 'estado' : k === '$' ? '$' : (nombreDe.get(o[k]) || (o[k] === App.avisar ? 'App.avisar' : '?')));
      }).join(' '));
      return exportador;
    },
  };
  ventana.PanelSesiones = {
    crear: function (o) {
      r.push('PanelSesiones.crear ' + Object.keys(o).sort().map(function (k) {
        const v = o[k];
        if (k === 'estilos' || k === 'modos') return k + '=' + JSON.stringify(v);
        if (k === 'estado' || k === '$') return k;
        if (k === 'refrescarBiblioteca') { v(); return k + '=[llamada]'; }
        return k + '=' + (nombreDe.get(v) || '?');
      }).join(' '));
      return { panel: true };
    },
  };

  cargar(ventana, ['dom', 'app-gestos', 'app-interfaz']);
  const e = App.estado;
  const $ = App.$;
  App.iniciarInterfaz();
  r.push('panelSesiones=' + JSON.stringify(e.panelSesiones) + ' pistas=' + JSON.stringify(e.pistas));

  const fijar = function (el, v) { if (v) for (const k in v) el[k] = v[k]; };
  const disparar = function (fn, ev, etiqueta) { r.push('>>> ' + etiqueta); fn(ev); };
  const evento = function (extra) {
    return Object.assign({ preventDefault: function () { r.push('preventDefault'); }, target: null }, extra);
  };

  // las dos situaciones: sin nada en marcha y con generador, visualizador y motor
  for (const situacion of ['vacio', 'completo']) {
    r.push('=== ' + nombreEscenario + ' ' + situacion);
    if (situacion === 'completo') {
      e.gen = { configurar: function (o) { r.push('gen.configurar ' + JSON.stringify(o)); } };
      e.motor = { ponerVolumen: function () {}, ponerReverb: function () {} };
      e.vis = {
        ponerModo: function (m) { r.push('vis.ponerModo ' + m); },
        ponerMovimientoReducido: function (v) { r.push('vis.ponerMovimientoReducido ' + v); },
        siguienteModo: function () { r.push('vis.siguienteModo'); return 'x'; },
        siguientePreset: function () { r.push('vis.siguientePreset'); return 'Preset'; },
      };
      e.tocando = true;
    }
    // cada escucha de un elemento, una vez, con lo que la persona habría escrito
    for (const l of dom.registrados()) {
      if (l.donde === 'document') continue;
      const el = $(l.donde);
      fijar(el, ESCRITO[l.donde]);
      const ev = evento({ target: el });
      if (/^(archivo-midi|carpeta-midi|archivo-sf2)$/.test(l.donde)) el.files = [{ name: 'uno' }, { name: 'dos' }];
      disparar(l.fn, ev, l.donde + '.' + l.evento);
    }
    // la query de movimiento reducido
    for (const l of escuchasVentana.filter(function (x) { return x.donde === 'matchMedia'; })) disparar(l.fn, evento(), 'matchMedia.change');
    // teclado: cada tecla sobre la página, un control de rango y un campo de texto
    for (const donde of ['otro', 'range', 'text']) {
      for (const k of [' ', 'n', 'N', 'v', 'p', 'f', 'r', 'h', 'm', 'ArrowUp', 'ArrowDown', '?', '/', 'x']) {
        const blanco = DomFalso.crear().elemento('blanco-' + donde, donde);
        const l = escuchasVentana.find(function (x) { return x.evento === 'keydown'; });
        disparar(l.fn, evento({ key: k, target: blanco }), 'keydown ' + k + ' sobre ' + donde);
      }
    }
    // arrastrar y soltar: entrar dos veces, salir tres, entrar y soltar
    const de = function (nombre) { return escuchasVentana.find(function (x) { return x.evento === nombre && x.donde === 'window'; }); };
    for (const paso of ['dragenter', 'dragenter', 'dragover', 'dragleave', 'dragleave', 'dragleave', 'dragenter']) disparar(de(paso).fn, evento(), paso);
    disparar(de('drop').fn, evento({ dataTransfer: { files: [{ name: 'a.mid' }, { name: 'b.sf2' }] } }), 'drop');
    // el panel se esconde solo: despertar, y luego que pase el tiempo con distintas condiciones
    $('ajustes').hidden = true;
    disparar(de('mousemove').fn, evento(), 'mousemove');
    disparar(de('touchstart').fn, evento(), 'touchstart');
    for (const [tocando, ajustesOculto, fijo] of [[true, true, false], [false, true, false], [true, false, false], [true, true, true]]) {
      e.tocando = tocando;
      $('ajustes').hidden = ajustesOculto;
      e.panelFijo = fijo;
      const t = dom.temporizadores[dom.temporizadores.length - 1];
      disparar(t.fn, undefined, 'temporizador tocando=' + tocando + ' oculto=' + ajustesOculto + ' fijo=' + fijo);
    }
    // los controles del sistema
    for (const tocando of [false, true]) {
      e.tocando = tocando;
      for (const l of controlesSistema) disparar(l.fn, undefined, 'mediaSession.' + l.evento + ' tocando=' + tocando);
    }
  }
  return r;
}

const resumen = (registro) => crypto.createHash('sha256').update(registro.join('\n')).digest('hex').slice(0, 16);

test('lo que hace la interfaz al arrancar y al usarse no cambia (hash de referencia)', () => {
  const partes = Object.keys(ESCENARIOS).map(function (n) { return trazar(n); });
  const todo = partes.reduce(function (a, p) { return a.concat(p); }, []);
  assert.ok(todo.length > 400, 'el registro es muy corto: ' + todo.length);
  assert.equal(resumen(trazar('inicial')), resumen(partes[0]), 'dos pasadas iguales dan el mismo registro');
  assert.equal(resumen(todo), '52c7937cc2e22dff');
});

test('al arrancar llena los selectores, enlaza los rangos y crea el exportador y el panel de sesiones', () => {
  const r = trazar('inicial').join('\n');
  assert.match(r, /estilo\.append\(option#\d+ value="auto" text="Automático \(cambia solo\)"\)/);
  assert.match(r, /estilo\.append\(option#\d+ value="b" text="Beta"\)/);
  assert.match(r, /modo-visual\.append\(option#\d+ value="y" text="Ye"\)/);
  for (const id of ['fidelidad', 'variacion', 'colorModal', 'contra', 'cambiosCompas', 'tempo', 'volumen', 'reverb']) assert.match(r, new RegExp('enlazarRango\\(' + id + ','), id);
  assert.match(r, /Exportador\.crear .*iniciarAudio=App\.iniciarAudio/);
  assert.match(r, /PanelSesiones\.crear .*modos=\["x","y"\]/);
  assert.match(r, /App\.cargarBiblioteca\(\)\n/);
  // cada tecla de atajo llega a su acción
  for (const m of ['alternar', 'siguienteSeccion', 'pantallaCompleta', 'ocultarPanel', 'alternarSilencio', 'cambiarVolumen']) assert.match(r, new RegExp('App\\.' + m + '\\('), m);
  // escribir en un campo de texto no dispara atajos: tras «f» sobre el texto no hay ninguna llamada
  assert.match(r, />>> keydown f sobre text\n>>> keydown r sobre text/);
  assert.match(r, />>> keydown f sobre otro\nApp\.pantallaCompleta\(\)\n>>> keydown r sobre otro/);
});
