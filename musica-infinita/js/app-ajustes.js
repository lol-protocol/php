/*
 * Ajustes y sesiones: leer y aplicar la configuración (favoritos, importar, exportar).
 *
 * Solo navegador. Parte de la aplicación (ver app.js): se carga antes de app.js.
 */
(function () {
  'use strict';

  const AppMusica = window.AppMusica;
  const { $, estado, guardarAjustes } = AppMusica;

  const G = window.Generador;
  const BD = window.Almacen.BD;

  const CLAVES_GENERACION = ['fidelidad', 'variacion', 'colorModal', 'contra', 'cambiosCompas', 'tempo', 'estilo'];

  /** Semilla, ajustes del compositor y canciones en uso: lo que hace falta para volver a oír esta música. */
  function configuracionActual() {
    if (!estado.semillaSesion) return null;
    const ajustes = {};
    for (const k of CLAVES_GENERACION) ajustes[k] = k === 'estilo' ? estado.ajustes.estilo : Number(estado.ajustes[k]);
    const enUso = estado.canciones.filter(function (c) { return c.activo && c.analisis; });
    // la pista de melodía elegida a mano en las canciones en uso: cambia lo que suena
    const pistas = {};
    for (const c of enUso) if (c.pistaElegida) pistas[c.id] = c.pistaElegida;
    return {
      semilla: estado.semillaSesion,
      ajustes: ajustes,
      canciones: enUso.map(function (c) { return c.id; }),
      pistas: pistas,
      generador: G.VERSION,
    };
  }

  /** Pone un ajuste en el estado y en su control (sin pasar por el generador). */
  function ponerAjuste(clave, valor) {
    estado.ajustes[clave] = valor;
    const c = AppMusica.controles[clave];
    if (c) {
      c.el.value = valor;
      c.pintar();
    } else if (clave === 'estilo') $('estilo').value = valor;
    else if (clave === 'bits') $('bits-grabacion').value = valor;
  }

  /**
   * Toca una configuración desde el principio: pone sus ajustes, deja en uso solo sus canciones
   * y empieza con su semilla. Devuelve {faltan: ids que ya no están en la biblioteca,
   * otraVersion: se guardó con otra versión del compositor}.
   */
  async function aplicarConfiguracion(conf) {
    for (const k of CLAVES_GENERACION) if (conf.ajustes[k] !== undefined) ponerAjuste(k, conf.ajustes[k]);
    const usar = new Set(conf.canciones);
    const faltan = conf.canciones.filter(function (id) { return !estado.canciones.some(function (c) { return c.id === id && c.analisis; }); });
    for (const c of estado.canciones) if (c.analisis) c.activo = usar.has(c.id);
    // las pistas de melodía de las canciones en uso vuelven a ser las de esa configuración (un favorito
    // guardado sin pistas, de antes de poder elegirlas, usa la melodía automática)
    const pistas = conf.pistas || {};
    for (const c of estado.canciones) {
      if (!c.analisis || !usar.has(c.id) || !c.candidatas) continue;
      const quiere = pistas[c.id] || null;
      if (c.pistaElegida !== quiere) AppMusica.fijarPista(c, quiere);
    }
    AppMusica.guardarApagados();
    guardarAjustes();
    // la semilla se muestra pero no se guarda con los ajustes (ver guardarAjustes)
    estado.ajustes.semilla = conf.semilla;
    $('semilla').value = conf.semilla;
    await AppMusica.iniciarAudio();
    if (!estado.tocando) await AppMusica.alternar();
    AppMusica.reiniciarConSemilla(conf.semilla);
    return { faltan: faltan, otraVersion: !!conf.generador && conf.generador !== G.VERSION };
  }

  /** Los ajustes de toda la aplicación, tal como se exportan (con la semilla que escribió la persona). */
  function ajustesApp() {
    return Object.assign({}, estado.ajustes, { semilla: estado.semillaPersistida == null ? estado.ajustes.semilla : estado.semillaPersistida });
  }

  /** Aplica ajustes importados: los controles, el motor y la visualización. */
  function aplicarAjustesApp(a) {
    for (const k of Object.keys(a)) {
      if (k === 'semilla') {
        estado.ajustes.semilla = a.semilla;
        estado.semillaPersistida = a.semilla;
        $('semilla').value = a.semilla;
      } else if (k === 'modoVisual') {
        estado.ajustes.modoVisual = a.modoVisual;
        $('modo-visual').value = a.modoVisual;
        if (estado.vis) estado.vis.ponerModo(a.modoVisual);
      } else if (k === 'autoVisual') {
        estado.ajustes.autoVisual = a.autoVisual;
        $('auto-visual').checked = a.autoVisual;
      } else {
        ponerAjuste(k, a[k]);
      }
    }
    // poner un volumen quita el silencio, como al mover el deslizador
    if (a.volumen !== undefined) estado.silenciado = false;
    if (a.volumen !== undefined && estado.motor) estado.motor.ponerVolumen(Number(a.volumen));
    if (a.reverb !== undefined && estado.motor) estado.motor.ponerReverb(Number(a.reverb));
    guardarAjustes();
  }

  /** Agrega a la biblioteca un MIDI que viene de una sesión importada (y lo guarda en el navegador). */
  async function agregarMidiImportado(c) {
    if (estado.canciones.some(function (x) { return x.id === c.id; })) return false;
    const nueva = { id: c.id, nombre: c.nombre, origen: 'propio', bytes: c.bytes, activo: c.activo };
    AppMusica.agregarCancion(nueva);
    try {
      await BD.guardarMidi({ id: c.id, nombre: c.nombre, bytes: window.Comun.copiaBuffer(c.bytes) });
    } catch (e) { /* queda solo en esta sesión */ }
    return true;
  }

  function cambiarVisual(modo) {
    estado.ajustes.modoVisual = modo;
    $('modo-visual').value = modo;
    guardarAjustes();
  }

  Object.assign(AppMusica, {
    CLAVES_GENERACION: CLAVES_GENERACION,
    configuracionActual: configuracionActual,
    ponerAjuste: ponerAjuste,
    aplicarConfiguracion: aplicarConfiguracion,
    ajustesApp: ajustesApp,
    aplicarAjustesApp: aplicarAjustesApp,
    agregarMidiImportado: agregarMidiImportado,
    cambiarVisual: cambiarVisual,
  });
})();
