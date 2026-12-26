'use strict';

// PanelSesionesListas.montar (panel-sesiones-listas.js) arma las listas de reproducción del panel de
// sesiones: elegir, crear, renombrar, borrar y editar sus elementos. Solo corre en el navegador, así
// que se carga en un contexto aislado con el DOM falso (pruebas/ayudas/dom-falso.js) y las Sesiones
// de verdad. Se anota todo lo que se crea y se escribe, se disparan todos los escuchas en un recorrido
// completo, y un hash resume el registro. Si se reordena el código y el hash no cambia, el panel hace
// lo mismo. Si cambias a propósito cómo es el panel, el hash cambia: actualízalo.

const test = require('node:test');
const assert = require('node:assert/strict');
const crypto = require('node:crypto');
const { cargar } = require('./ayudas/modulos.js');
const DomFalso = require('./ayudas/dom-falso.js');
const S = require('../js/sesiones.js');

function trazar() {
  // los ids de las listas salen de la hora: con una hora fija que avanza de a uno, son los mismos en cada pasada
  const ahoraReal = Date.now;
  let reloj = 1700000000000;
  Date.now = () => reloj++;
  try {
    return recorrer();
  } finally {
    Date.now = ahoraReal;
  }
}

function recorrer() {
  const dom = DomFalso.crear();
  const r = dom.registro;
  const respuestas = { prompt: ['Mi lista', 'Otra'], confirm: [false, true] };
  const ventana = {
    Sesiones: S,
    Generador: require('../js/generador.js'),
    document: dom.documento,
    prompt: function (t, v) { r.push('prompt(' + t + ',' + v + ')'); return respuestas.prompt.length ? respuestas.prompt.shift() : null; },
    confirm: function (t) { r.push('confirm(' + t + ')'); return respuestas.confirm.shift(); },
  };
  cargar(ventana, ['dom', 'panel-sesiones-ayudas', 'panel-sesiones-listas']);

  const AJ = { fidelidad: 0.7, variacion: 0.4, estilo: 'pop' };
  const fav = (nombre, semilla) => S.crearFavorito({ nombre: nombre, semilla: semilla, ajustes: AJ, canciones: [], generador: 1, ahora: 1000 });
  const datos = { listas: [], favoritos: [fav('Uno', 's1'), fav('Dos', 's2')] };
  const estado = { canciones: [{ id: 'propio:a', nombre: 'A', midi: {} }, { id: 'ejemplo:b', nombre: 'B', midi: null }] };
  const espacio = {
    app: { avisar: (t) => r.push('avisar(' + t + ')') },
    $: dom.documento.getElementById,
    estado: estado,
    datos: datos,
    guardar: () => r.push('guardar(listas=' + datos.listas.length + ')'),
    listaActual: null,
    reproduccion: null,
  };
  ventana.PanelSesionesListas.montar(espacio);
  r.push('espacio: ' + Object.keys(espacio).sort().join(','));

  const disparar = (nombre, evento, ev, etiqueta) => {
    const l = dom.registrados(nombre, evento);
    assert.equal(l.length, 1, nombre + ' ' + evento);
    r.push('>>> ' + etiqueta);
    l[0].fn(ev || {});
  };
  const boton = (titulo, n) => dom.creados.filter((e) => e.title === titulo)[n];
  const pulsar = (titulo, n) => { const b = boton(titulo, n); r.push('>>> ' + titulo + ' ' + n); dom.registrados(b.nombre, 'click')[0].fn({}); };

  r.push('=== sin listas');
  espacio.pintarListas();
  disparar('lista-agregar-fav-btn', 'click', null, 'agregar sin lista (nadie lo ve: está desactivado)');
  r.push('=== crear dos listas');
  disparar('lista-nueva', 'click', null, 'nueva');
  disparar('lista-nueva', 'click', null, 'nueva');
  const [primera, segunda] = datos.listas;
  r.push('=== agregar favoritos y MIDI a la segunda');
  dom.documento.getElementById('lista-agregar-fav').value = datos.favoritos[1].id;
  dom.documento.getElementById('lista-minutos').value = '8';
  disparar('lista-agregar-fav-btn', 'click', null, 'agregar favorito 8 min');
  dom.documento.getElementById('lista-minutos').value = '';
  dom.documento.getElementById('lista-agregar-fav').value = datos.favoritos[0].id;
  disparar('lista-agregar-fav-btn', 'click', null, 'agregar favorito sin minutos');
  dom.documento.getElementById('lista-agregar-midi').value = 'propio:a';
  disparar('lista-agregar-midi-btn', 'click', null, 'agregar MIDI');
  dom.documento.getElementById('lista-agregar-midi').value = '';
  disparar('lista-agregar-midi-btn', 'click', null, 'agregar MIDI vacío');
  dom.documento.getElementById('lista-agregar-fav').value = '';
  disparar('lista-agregar-fav-btn', 'click', null, 'agregar favorito vacío');
  r.push('=== mover y quitar');
  espacio.reproduccion = { lista: segunda.id, indice: 1 };
  espacio.pintarListas();
  pulsar('Subir', 1);
  pulsar('Bajar', 0);
  pulsar('Quitar de la lista', 2);
  r.push('=== cambiar de lista, modo y repetir');
  disparar('lista-sel', 'change', { target: { value: primera.id } }, 'elegir la primera');
  disparar('lista-aleatorio', 'change', { target: { checked: true } }, 'aleatorio');
  disparar('lista-repetir', 'change', { target: { checked: true } }, 'repetir');
  r.push('=== renombrar');
  disparar('lista-renombrar', 'click', null, 'renombrar');
  disparar('lista-renombrar', 'click', null, 'renombrar cancelado');
  r.push('=== borrar: dice que no, luego que sí (con la lista sonando)');
  espacio.reproduccion = { lista: primera.id, indice: 0 };
  disparar('lista-borrar', 'click', null, 'borrar no');
  disparar('lista-borrar', 'click', null, 'borrar sí');
  r.push('reproduccion=' + JSON.stringify(espacio.reproduccion) + ' actual=' + (espacio.listaActual === segunda.id));
  r.push('=== el tope de listas');
  const tope = S.MAX.listas;
  while (datos.listas.length < tope) datos.listas.push(S.crearLista('L' + datos.listas.length, datos.listas));
  respuestas.prompt.push('Una más');
  disparar('lista-nueva', 'click', null, 'nueva con el tope');
  r.push('=== un elemento roto');
  datos.listas = [S.agregarItem(S.crearLista('Rota', []), { tipo: 'favorito', ref: 'no-existe', minutos: 3 })];
  espacio.listaActual = datos.listas[0].id;
  espacio.pintarListas();
  r.push('nombreItem=' + espacio.nombreItem(espacio.resolver(datos.listas[0])[0]) + ' lista=' + espacio.lista().nombre);
  return { registro: r, creados: dom.creados.length };
}

const resumen = (registro) => crypto.createHash('sha256').update(registro.join('\n')).digest('hex').slice(0, 16);

test('las listas de reproducción del panel no cambian (hash de referencia)', () => {
  const a = trazar();
  assert.equal(resumen(trazar().registro), resumen(a.registro), 'dos pasadas iguales dan el mismo registro');
  assert.ok(a.registro.length > 150, 'el registro es muy corto: ' + a.registro.length);
  assert.equal(resumen(a.registro), '85345fd9b59b4fc1');
});

test('crea, edita y borra listas, y avisa si no hay favoritos o si llegó al tope', () => {
  const r = trazar().registro.join('\n');
  assert.match(r, /^espacio: \$,app,datos,estado,guardar,lista,listaActual,nombreItem,pintarListas,reemplazarLista,reproduccion,resolver$/m);
  assert.match(r, /avisar\(Primero guarda algún favorito\.\)/);
  assert.match(r, /avisar\(Llegaste al tope de \d+ listas\.\)/);
  assert.match(r, /confirm\(¿Borrar la lista «Mi lista»\?\)/);
  assert.match(r, /reproduccion=null actual=true/);
  assert.match(r, /nombreItem=favorito borrado lista=Rota/);
});
