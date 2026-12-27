/*
 * El panel de sesiones: favoritos (una semilla con sus ajustes y sus canciones), listas de
 * reproducción, historial de lo que sonó, y exportar e importar la sesión. Solo navegador.
 *
 * La lógica (validar, fusionar, elegir el siguiente de una lista…) está en sesiones.js, con
 * sus pruebas. Aquí solo se une con la aplicación y se dibuja.
 *
 * PanelSesiones.crear(app) recibe de la aplicación: el estado, $, avisar, descargar,
 * configuracionActual, aplicarConfiguracion, tocarMidi, volverAInfinito, ajustesApp, aplicarAjustesApp,
 * agregarMidiImportado, refrescarBiblioteca, y las listas de estilos y modos.
 */
(function (raiz) {
  'use strict';

  const S = raiz.Sesiones;
  const Almacen = raiz.Almacen;

  function crear(app) {
    const $ = app.$;
    const estado = app.estado;
    const opciones = { estilos: app.estilos, modos: app.modos };

    // ---- lo guardado, saneado
    const crudo = Almacen.cargarSesiones();
    const datos = {
      favoritos: (Array.isArray(crudo.favoritos) ? crudo.favoritos : []).slice(0, S.MAX.favoritos).map(function (f) { return S.validarFavorito(f, opciones); }).filter(Boolean),
      listas: (Array.isArray(crudo.listas) ? crudo.listas : []).slice(0, S.MAX.listas).map(S.validarLista).filter(Boolean),
      historial: (Array.isArray(crudo.historial) ? crudo.historial : []).slice(-S.MAX.historial).map(function (h) { return S.validarCorrida(h, opciones); }).filter(Boolean),
    };

    function guardar() {
      if (!Almacen.guardarSesiones(datos)) app.avisar('No se pudo guardar en el navegador (¿sin espacio?).');
    }

    // ---- aplicar una configuración y avisar de lo que falte
    async function tocarConfiguracion(conf, nombre) {
      const r = await app.aplicarConfiguracion(conf);
      const avisos = [];
      if (r.faltan.length) avisos.push(r.faltan.length + ' canción(es) de esta configuración ya no están en la biblioteca: no suenan');
      if (r.otraVersion) avisos.push('se guardó con otra versión del compositor: puede sonar distinto');
      if (avisos.length) app.avisar('«' + nombre + '»: ' + avisos.join('; ') + '.');
      return r;
    }

    // ================================================================ favoritos

    // el espacio que comparten los módulos del panel: lo de aquí y lo que cada uno registra
    const espacio = { app: app, $: $, estado: estado, datos: datos, opciones: opciones, guardar: guardar, tocarConfiguracion: tocarConfiguracion };
    espacio.listaActual = datos.listas.length ? datos.listas[0].id : null;
    espacio.reproduccion = null; // {lista, rep, indice, hasta, midiId, ocupado}

    raiz.PanelSesionesFavoritos.montar(espacio);
    raiz.PanelSesionesHistorial.montar(espacio);
    raiz.PanelSesionesListas.montar(espacio);
    raiz.PanelSesionesReproductor.montar(espacio);
    raiz.PanelSesionesArchivo.montar(espacio);

    // ================================================================ ganchos de la aplicación

    let ultimoEstado = 0;
    estado.alInfo = function (info) {
      const conf = app.configuracionActual();
      if (!conf) return;
      datos.historial = S.registrarSeccion(datos.historial, conf, info);
      guardar();
      if ($('s-historial').open) espacio.pintarHistorial();
    };
    estado.alTick = function (ahora) {
      if (!espacio.reproduccion) return;
      if (espacio.reproduccion.hasta != null && ahora >= espacio.reproduccion.hasta) espacio.avanzar();
      if (ahora - ultimoEstado > 1) {
        ultimoEstado = ahora;
        $('lista-estado').textContent = espacio.textoEstado();
      }
    };
    estado.alTerminarMidi = function () {
      if (!espacio.reproduccion || !espacio.reproduccion.midiId || !estado.midiActual || estado.midiActual.id !== espacio.reproduccion.midiId) return false;
      espacio.avanzar();
      return true;
    };
    estado.alBiblioteca = function () {
      if ($('s-listas').open) espacio.pintarListas();
    };

    espacio.pintarTodo = function () {
      espacio.pintarFavoritos();
      espacio.pintarListas();
      espacio.pintarHistorial();
    };
    for (const id of ['s-listas', 's-historial']) $(id).addEventListener('toggle', espacio.pintarTodo);
    espacio.pintarTodo();

    return {
      datos: datos,
      pintar: espacio.pintarTodo,
      tocarLista: function (id) {
        espacio.listaActual = id;
        espacio.pintarListas();
        $('lista-tocar').click();
      },
      lista: function () { return espacio.reproduccion; },
    };
  }

  raiz.PanelSesiones = { crear: crear };
})(window);
