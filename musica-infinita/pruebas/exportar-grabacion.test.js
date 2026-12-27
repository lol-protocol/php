'use strict';

// ExportarGrabacion.crear (exportar-grabacion.js) graba lo que suena a un FLAC: con un AudioWorklet,
// o con un ScriptProcessor si el navegador no deja cargar el worklet (por ejemplo desde file://), y al
// terminar vacía el codificador, lo descarga y avisa. Solo corre en el navegador, y navegador.js no
// lo toca, así que aquí se carga en un contexto aislado con el DOM falso (pruebas/ayudas/dom-falso.js),
// un audio, un codificador y unos globales de navegador falsos que lo anotan todo. Se recorren los dos
// caminos, las dos formas de terminar (el worklet avisa, o se agota el segundo de espera), los bits y
// la grabación que empieza con la música parada, y un hash resume el registro. Si se reordena el
// código y el hash no cambia, la grabación hace lo mismo. Si cambias a propósito cómo graba, el hash
// cambia: actualízalo.

const test = require('node:test');
const assert = require('node:assert/strict');
const crypto = require('node:crypto');
const { cargar } = require('./ayudas/modulos.js');
const DomFalso = require('./ayudas/dom-falso.js');

const hashTexto = (s) => crypto.createHash('sha256').update(s).digest('hex').slice(0, 12);

/** Un contexto de audio falso: lo que el grabador le pide, anotado. */
function audio(r, { worklet }) {
  let n = 0;
  const nodo = (nombre) => ({
    nombre: nombre,
    connect: function (x) { r.push(nombre + '.connect(' + (x.nombre || '?') + ')'); },
    disconnect: function () { r.push(nombre + '.disconnect()'); },
  });
  const ctx = {
    sampleRate: 48000,
    destination: { nombre: 'destino' },
    createGain: function () {
      const g = nodo('silencio#' + (++n));
      g.gain = new Proxy({}, { set: function (t, k, v) { t[k] = v; r.push(g.nombre + '.gain.' + k + '=' + v); return true; } });
      return g;
    },
    createScriptProcessor: function (tam, ent, sal) {
      const sp = nodo('procesador#' + (++n));
      r.push('createScriptProcessor(' + tam + ',' + ent + ',' + sal + ')');
      return sp;
    },
    audioWorklet: {
      addModule: function (url) {
        r.push('addModule(' + url + ')');
        return worklet ? Promise.resolve() : Promise.reject(new Error('sin worklet'));
      },
    },
  };
  return ctx;
}

/** Todo el entorno de una grabación: el estado, el DOM falso y los globales del navegador. */
function entorno(opciones) {
  const dom = DomFalso.crear();
  const r = dom.registro;
  const ctx = audio(r, opciones);
  const tiempos = { ahora: 1000 };
  const nodos = [];
  const encs = [];
  const ventana = Object.assign({
    document: dom.documento,
    Flac: {
      CodificadorFlac: class {
        constructor(o) {
          this.total = 0;
          this.frecuencia = o.frecuencia;
          this.opciones = o;
          encs.push(this);
          r.push('Codificador(' + JSON.stringify(o) + ')');
        }
        get totalMuestras() { return this.total; }
        agregar(canales) { this.total += canales[0].length; r.push('enc.agregar(' + canales.length + ' canales de ' + canales[0].length + ': ' + canales.map((c) => JSON.stringify(Array.from(c.slice(0, 3)))).join(' ') + ')'); }
        terminar() { r.push('enc.terminar()'); return ['parte-1', 'parte-2']; }
      },
    },
    Planificador: { nombreArchivo: function (ext) { r.push('nombreArchivo(' + ext + ')'); return 'musica.' + ext; } },
    performance: { now: function () { return tiempos.ahora; } },
    URL: { createObjectURL: function (b) { r.push('createObjectURL(' + b.type + ')'); return 'blob:grabador'; }, revokeObjectURL: function (u) { r.push('revokeObjectURL(' + u + ')'); } },
    Blob: class { constructor(partes, o) { this.partes = partes; this.type = o.type; r.push('Blob(' + o.type + ', ' + partes.length + ' partes: ' + partes.map((p) => (/class Grabador/.test(p) ? 'worklet#' + hashTexto(p) : p)).join(',') + ')'); } },
    AudioWorkletNode: class {
      constructor(c, nombre, o) {
        this.nombre = 'worklet#' + (nodos.length + 1);
        this.port = { postMessage: function (m) { r.push('port.postMessage(' + m + ')'); if (opciones.respondeFin) Promise.resolve().then(function () { nodos[nodos.length - 1].port.onmessage({ data: 'fin' }); }); } };
        nodos.push(this);
        r.push('AudioWorkletNode(' + nombre + ', ' + JSON.stringify(o) + ')');
      }
      connect(x) { r.push(this.nombre + '.connect(' + (x.nombre || '?') + ')'); }
      disconnect() { r.push(this.nombre + '.disconnect()'); }
    },
    Date: class extends Date { constructor() { super('2026-03-04T05:06:07Z'); } },
  }, dom.temporizadoresFalsos());
  const estado = {
    grabacion: null,
    tocando: !!opciones.tocando,
    ctx: ctx,
    workletListo: !!opciones.workletListo,
    ajustes: { bits: opciones.bits || '16' },
    semillaSesion: 'sem-1',
    motor: { salida: { nombre: 'salida', connect: function (x) { r.push('salida.connect(' + x.nombre + ')'); }, disconnect: function (x) { r.push('salida.disconnect(' + x.nombre + ')'); if (opciones.fallaDesconectar) throw new Error('ya estaba'); } } },
  };
  const app = {
    estado: estado,
    $: dom.documento.getElementById,
    avisar: function (m) { r.push('avisar(' + m + ')'); },
    alternar: async function () { r.push('alternar()'); estado.tocando = true; },
    iniciarAudio: async function () { r.push('iniciarAudio()'); },
    descargar: function (b, nombre) { r.push('descargar(' + b.type + ', ' + b.partes.join('+') + ', ' + nombre + ')'); },
  };
  cargar(ventana, ['exportar-grabacion']);
  return { dom: dom, r: r, estado: estado, ventana: ventana, acciones: ventana.ExportarGrabacion.crear(app), tiempos: tiempos, nodos: nodos, encs: encs };
}

async function grabar(e, etiqueta, quehacer) {
  e.r.push('=== ' + etiqueta);
  await e.acciones.alternarGrabacion();
  await quehacer(e);
  e.r.push('>>> detener');
  await e.acciones.alternarGrabacion();
}

async function trazar() {
  const todo = [];
  // 1. con AudioWorklet, con la música parada (la grabación la arranca), 24 bits, el worklet avisa al terminar
  let e = entorno({ worklet: true, tocando: false, bits: '24', respondeFin: true });
  await grabar(e, 'worklet 24 bits, música parada', async (x) => {
    const nodo = x.nodos[0];
    // izquierdo y derecho distintos, para que se note si se cruzan
    nodo.port.onmessage({ data: [new Float32Array(96000).fill(0.25), new Float32Array(96000).fill(0.75)] });
    nodo.port.onmessage({ data: [new Float32Array(28800).fill(-0.5), new Float32Array(28800).fill(0.125)] });
    nodo.port.onmessage({ data: 'fin' });
    x.tiempos.ahora += 65500;
    x.dom.temporizadores.find((t) => t.repetido).fn();
  });
  // 2. otra grabación en el mismo contexto: el worklet ya está cargado
  e.r.push('workletListo=' + e.estado.workletListo);
  e.tiempos.ahora += 1000;
  e.estado.ajustes.bits = '16';
  await grabar(e, 'worklet ya cargado, música sonando, 16 bits', async () => {});
  todo.push(...e.r);
  // 3. el worklet nunca avisa: se acaba el segundo de espera
  e = entorno({ worklet: true, tocando: true, bits: '24', respondeFin: false });
  e.r.push('=== worklet que no responde');
  await e.acciones.alternarGrabacion();
  const fin = e.acciones.alternarGrabacion();
  await Promise.resolve();
  const espera = e.dom.temporizadores.filter((t) => !t.repetido).pop();
  e.r.push('espera ' + espera.ms + ' ms');
  espera.fn();
  await fin;
  todo.push(...e.r);
  // 4. sin AudioWorklet: ScriptProcessor, estéreo y mono, y la salida ya desconectada al terminar
  e = entorno({ worklet: false, tocando: true, bits: '8', fallaDesconectar: true });
  await grabar(e, 'script processor, bits raros', async (x) => {
    const sp = x.estado.grabacion.nodo;
    const entrada = (canales) => ({ inputBuffer: { numberOfChannels: canales.length, getChannelData: (i) => Float32Array.from(canales[i], (v) => v) } });
    sp.onaudioprocess(entrada([[0.1, 0.2, 0.3], [0.4, 0.5, 0.6]]));
    sp.onaudioprocess(entrada([[0.7, 0.8]]));
  });
  todo.push(...e.r);
  return todo;
}

const resumen = (registro) => crypto.createHash('sha256').update(registro.join('\n')).digest('hex').slice(0, 16);

test('la grabación a FLAC no cambia (hash de referencia)', async () => {
  const a = await trazar();
  assert.equal(resumen(await trazar()), resumen(a), 'dos pasadas iguales dan el mismo registro');
  assert.ok(a.length > 80, 'el registro es muy corto: ' + a.length);
  assert.equal(resumen(a), '0d058bc0d000940e');
});

test('graba con el worklet o con el ScriptProcessor, y al terminar descarga el FLAC y avisa', async () => {
  const r = (await trazar()).join('\n');
  // el worklet se carga una sola vez
  assert.equal((r.match(/addModule\(/g) || []).length, 3, 'la primera grabación, la que no responde y la que falla; la segunda ya lo tenía cargado');
  assert.match(r, /createScriptProcessor\(4096,2,2\)/);
  // los bits: 24 pasan tal cual, lo demás es 16
  assert.match(r, /Codificador\(\{"frecuencia":48000,"canales":2,"bits":24,/);
  assert.match(r, /Codificador\(\{"frecuencia":48000,"canales":2,"bits":16,/);
  assert.doesNotMatch(r, /"bits":8,/);
  // la etiqueta lleva la semilla y la fecha
  assert.match(r, /"COMMENT":"semilla sem-1","DATE":"2026-03-04"/);
  // el tiempo grabado se muestra como minutos:segundos
  assert.match(r, /tiempo-grabacion\.textContent="1:05"/);
  // al terminar: botón, descarga y aviso
  assert.match(r, /grabar\.textContent="● Grabar"/);
  assert.match(r, /descargar\(audio\/flac, parte-1\+parte-2, musica\.flac\)/);
  assert.match(r, /avisar\(Grabación lista: 3 s en FLAC de 24 bits\.\)/);
  assert.match(r, /avisar\(Grabación lista: 0 s en FLAC de 16 bits\.\)/);
  // si el worklet no responde, se espera un segundo y se sigue
  assert.match(r, /espera 1000 ms/);
});

test('pulsar «Grabar» dos veces seguidas no arranca dos grabaciones', async () => {
  const e = entorno({ worklet: true, tocando: true, respondeFin: true });
  const primera = e.acciones.alternarGrabacion();
  const segunda = e.acciones.alternarGrabacion(); // el worklet aún se está cargando: no hay grabación guardada todavía
  await Promise.all([primera, segunda]);
  assert.equal(e.encs.length, 1, 'un solo codificador');
  assert.equal(e.nodos.length, 1, 'un solo nodo de grabación');
  assert.ok(e.estado.grabacion, 'la grabación queda en marcha');
  // y se puede detener con normalidad
  await e.acciones.alternarGrabacion();
  assert.equal(e.estado.grabacion, null);
});

test('al detener no queda nada conectado ni la URL del worklet sin liberar', async () => {
  for (const worklet of [true, false]) {
    const e = entorno({ worklet: worklet, tocando: true, respondeFin: true });
    await grabar(e, 'una toma', async () => {});
    const r = e.r.join('\n');
    assert.match(r, /silencio#1\.disconnect\(\)/, 'el nodo mudo hacia la salida se suelta (worklet: ' + worklet + ')');
    assert.match(r, /revokeObjectURL\(blob:grabador\)/, 'la URL del código del grabador se libera');
  }
});
