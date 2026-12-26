/*
 * La lista de canciones del panel: una fila por canción y cuántas están en uso.
 *
 * Solo navegador. Parte de la aplicación (ver app.js): se carga antes de app.js.
 */
(function () {
  'use strict';

  const AppMusica = window.AppMusica;
  const { $, estado } = AppMusica;

  const A = window.Analisis;
  const T = window.Teoria;
  const BD = window.Almacen.BD;

  /** La casilla de «usar en la música infinita» de una canción. */
  function casillaDeUso(c) {
    const chk = document.createElement('input');
    chk.type = 'checkbox';
    chk.checked = c.activo;
    chk.disabled = !c.analisis;
    chk.title = 'Usar en la música infinita';
    chk.setAttribute('aria-label', 'Usar «' + c.nombre + '» en la música infinita');
    chk.addEventListener('change', function () {
      c.activo = chk.checked;
      AppMusica.guardarApagados();
      AppMusica.actualizarGenerador();
      contar();
    });
    return chk;
  }

  /** Lo que se sabe de una canción: su tonalidad, tempo, compás y frases; o por qué no hay melodía. */
  function datosDeCancion(c) {
    const meta = document.createElement('span');
    meta.className = 'meta';
    if (c.analisis) {
      const a = c.analisis;
      meta.textContent = T.nombreTonalidad(a.tonica, a.modo) + ' · ' + a.bpm + ' bpm · ' + a.compas.join('/') + ' · ' + a.frases.length + ' frases';
    } else meta.textContent = c.error ? 'no se pudo leer' : 'sin melodía';
    return meta;
  }

  /** El desplegable para elegir qué pista es la melodía (solo si el MIDI tiene más de una candidata). */
  function selectorDePista(c) {
    const sel = document.createElement('select');
    sel.className = 'pista';
    sel.title = 'Qué pista es la melodía (la que se cita)';
    sel.setAttribute('aria-label', 'Pista de la melodía de ' + c.nombre);
    const auto = c.candidatas.find(function (x) { return x.automatica; });
    sel.append(window.Dom.opcion('', 'Melodía: automática' + (auto ? ' (' + A.describir(auto) + ')' : '')));
    // los grupos de menos de 6 notas no tienen puntaje y no se ofrecen
    const ofrecidas = c.candidatas.filter(function (x) { return x.puntaje !== null || x.todas; });
    window.Dom.agregarOpciones(sel, ofrecidas, function (x) { return x.clave; }, A.describir);
    sel.value = c.pistaElegida || '';
    sel.addEventListener('change', function () { AppMusica.elegirPista(c, sel.value); });
    return sel;
  }

  /** El botón de quitar una canción propia de la biblioteca (borra también su copia guardada en el navegador). */
  function botonDeQuitar(c) {
    const borrar = document.createElement('button');
    borrar.textContent = '✕';
    borrar.title = 'Quitar de la biblioteca';
    borrar.setAttribute('aria-label', 'Quitar «' + c.nombre + '» de la biblioteca');
    borrar.addEventListener('click', async function () {
      if (!confirm('¿Quitar «' + c.nombre + '» de la biblioteca de este navegador?')) return;
      estado.canciones.splice(estado.canciones.indexOf(c), 1);
      try { await BD.borrarMidi(c.id); } catch (e) { /* ya no estaba */ }
      pintarLista();
      AppMusica.actualizarGenerador();
    });
    return borrar;
  }

  /** Una fila de la lista: casilla, nombre, datos, pista de melodía, «tal cual» y quitar (si es propia). */
  function filaDeCancion(c) {
    const li = document.createElement('li');
    if (estado.midiActual === c) li.className = 'sonando';
    const chk = casillaDeUso(c);
    const nom = document.createElement('span');
    nom.className = 'nombre';
    nom.textContent = c.nombre;
    nom.title = c.nombre;
    const meta = datosDeCancion(c);
    const pista = document.createElement('span');
    if (c.candidatas && c.candidatas.length >= 2) pista.append(selectorDePista(c));
    const tal = document.createElement('button');
    tal.textContent = '▶ tal cual';
    tal.disabled = !c.midi;
    tal.addEventListener('click', function () { AppMusica.tocarMidi(c); });
    li.append(chk, nom, meta, pista, tal);
    li.append(c.origen === 'propio' ? botonDeQuitar(c) : document.createElement('span'));
    return li;
  }

  function pintarLista() {
    const ul = $('lista');
    ul.textContent = '';
    for (const c of estado.canciones) ul.append(filaDeCancion(c));
    contar();
    if (estado.alBiblioteca) estado.alBiblioteca();
  }

  function contar() {
    const act = estado.canciones.filter(function (c) { return c.activo && c.analisis; }).length;
    $('cuenta').textContent = act + ' de ' + estado.canciones.length + ' en uso';
  }

  Object.assign(AppMusica, {
    pintarLista: pintarLista,
    contar: contar,
  });
})();
