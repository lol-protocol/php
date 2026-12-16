/*
 * Estado de la aplicación y sus ajustes guardados.
 *
 * Crea el espacio compartido AppMusica, donde cada módulo de app-*.js deja sus funciones para los demás.
 *
 * Solo navegador. Parte de la aplicación (ver app.js): se carga antes de app.js.
 */
(function () {
  'use strict';

  const AppMusica = window.AppMusica = {};

  const $ = function (id) { return document.getElementById(id); };

  const G = window.Generador;
  const V = window.Visualizador;

  const AJUSTES_POR_OMISION = { movimientoReducido: null, fidelidad: 0.6, variacion: 0.4, colorModal: 0.3, contra: 0.6, cambiosCompas: 0.15, estilo: 'auto', tempo: 1, volumen: 0.8, reverb: 0.55, modoVisual: 'milkdrop', autoVisual: true, bits: '16', semilla: '' };

  const estado = {
    canciones: [], // {id, nombre, origen: 'ejemplo'|'propio', bytes, midi, analisis, activo}
    ctx: null,
    motor: null,
    vis: null,
    gen: null,
    base: 0, // tiempo de audio en que empieza el tiempo 0 del generador
    reloj: null,
    tocando: false,
    modo: 'infinito', // o 'midi'
    midiActual: null,
    colaMidi: null,
    infos: [],
    sf: null,
    sfNombre: null,
    grabacion: null,
    ajustes: Object.assign({}, AJUSTES_POR_OMISION),
    ultimoCambioVisual: 0,
    pistas: {}, // la pista de melodía elegida a mano por canción: {id: clave}
    semillaPersistida: null,
    semillaSesion: null,
    // ganchos que ponen las sesiones (panel-sesiones.js)
    alInfo: null,
    alTick: null,
    alTerminarMidi: null,
    alBiblioteca: null,
    panelVisual: null,
  };

  // La semilla que se guarda con los ajustes es la que la persona escribió, no la de un favorito
  // que está sonando: si no, al abrir la aplicación otra vez sonaría siempre esa misma música.
  function guardarAjustes() {
    const a = Object.assign({}, estado.ajustes);
    if (estado.semillaPersistida != null) a.semilla = estado.semillaPersistida;
    window.Almacen.guardarAjustes(a);
  }

  function cargarAjustes() {
    window.Almacen.cargarAjustes(estado.ajustes);
    const a = estado.ajustes;
    // lo guardado puede estar editado o dañado: cada valor vuelve a su rango
    const rango = { volumen: [0, 1], fidelidad: [0, 1], variacion: [0, 1], colorModal: [0, 1], contra: [0, 1], cambiosCompas: [0, 1], tempo: [0.6, 1.4], reverb: [0, 1.2] };
    for (const k of Object.keys(rango)) a[k] = Math.min(rango[k][1], Math.max(rango[k][0], a[k]));
    if (a.estilo !== 'auto' && !Object.prototype.hasOwnProperty.call(G.ESTILOS, a.estilo)) a.estilo = 'auto';
    if (V.MODOS.indexOf(a.modoVisual) < 0) a.modoVisual = AJUSTES_POR_OMISION.modoVisual;
    if (a.bits !== '16' && a.bits !== '24') a.bits = '16';
    a.semilla = a.semilla.slice(0, 200);
    estado.semillaPersistida = estado.ajustes.semilla;
  }

  Object.assign(AppMusica, { $: $, AJUSTES_POR_OMISION: AJUSTES_POR_OMISION, estado: estado, guardarAjustes: guardarAjustes, cargarAjustes: cargarAjustes });
})();
