/*
 * La biblioteca: ejemplos y MIDI propios, su guardado y la elección de pista de melodía.
 *
 * Solo navegador. Parte de la aplicación (ver app.js): se carga antes de app.js.
 */
(function () {
  'use strict';

  const AppMusica = window.AppMusica;
  const { estado } = AppMusica;

  const M = window.MidiArchivo;
  const A = window.Analisis;
  const E = window.Ejemplos;
  const BD = window.Almacen.BD;

  const EXT_MIDI = ['mid', 'midi', 'kar', 'rmi'];

  function agregarCancion(c) {
    try {
      c.midi = M.leer(c.bytes);
      c.candidatas = A.candidatas(c.midi);
      c.pistaElegida = estado.pistas[c.id] || null;
      c.analisis = A.analizar(c.midi, c.nombre, { melodia: c.pistaElegida });
      if (c.analisis && c.analisis.melodiaPedidaInvalida) {
        // la pista guardada ya no existe en este archivo: se olvida
        c.pistaElegida = null;
        delete estado.pistas[c.id];
        window.Almacen.guardarPistas(estado.pistas);
      }
    } catch (e) {
      c.error = e.message;
    }
    estado.canciones.push(c);
  }

  function cancionesActivas() {
    return estado.canciones.filter(function (c) { return c.activo && c.analisis; }).map(function (c) { return c.analisis; });
  }

  async function cargarBiblioteca() {
    for (const ej of E.EJEMPLOS) {
      agregarCancion({ id: 'ejemplo:' + ej.id, nombre: ej.nombre, origen: 'ejemplo', bytes: E.aMidi(ej), activo: true });
    }
    const apagados = window.Almacen.cargarApagados();
    const desactivados = new Set(apagados || []);
    try {
      // lo que haya en IndexedDB puede venir dañado: solo se usan registros con forma de MIDI guardado
      const propios = (await BD.todosMidis()).filter(function (r) {
        return r && typeof r.id === 'string' && r.bytes && typeof r.bytes.byteLength === 'number';
      }).map(function (r) { return { id: r.id, nombre: typeof r.nombre === 'string' && r.nombre ? r.nombre : 'Sin nombre', bytes: r.bytes }; });
      propios.sort(function (a, b) { return a.nombre.localeCompare(b.nombre, 'es'); });
      for (const r of propios) {
        agregarCancion({ id: r.id, nombre: r.nombre, origen: 'propio', bytes: new Uint8Array(r.bytes), activo: true });
      }
      const sf = await BD.leer('soundfont');
      if (sf && sf.bytes && typeof sf.bytes.byteLength === 'number') AppMusica.usarSoundFont(new Uint8Array(sf.bytes), typeof sf.nombre === 'string' ? sf.nombre : 'SoundFont', false);
    } catch (e) {
      AppMusica.avisar('No se pudo abrir el almacenamiento del navegador: los MIDI que cargues no se guardarán.');
    }
    // si hay MIDI propios, los ejemplos empiezan apagados (la música es la tuya)
    const hayPropios = estado.canciones.some(function (c) { return c.origen === 'propio'; });
    for (const c of estado.canciones) {
      if (desactivados.has(c.id)) c.activo = false;
      else if (hayPropios && c.origen === 'ejemplo' && !apagados) c.activo = false;
    }
    AppMusica.pintarLista();
  }

  function guardarApagados() {
    const ids = estado.canciones.filter(function (c) { return !c.activo; }).map(function (c) { return c.id; });
    window.Almacen.guardarApagados(ids);
  }

  async function cargarArchivos(archivos) {
    let nuevos = 0;
    let fallidos = 0;
    const ilegibles = [];
    for (const f of archivos) {
      const ext = (f.name.split('.').pop() || '').toLowerCase();
      if (ext === 'sf2' || ext === 'sf3') {
        const bytes = new Uint8Array(await f.arrayBuffer());
        AppMusica.usarSoundFont(bytes, f.name, true);
        continue;
      }
      if (EXT_MIDI.indexOf(ext) < 0) continue;
      const bytes = new Uint8Array(await f.arrayBuffer());
      const nombre = f.name.slice(0, -(ext.length + 1));
      const id = 'propio:' + nombre + ':' + bytes.length;
      if (estado.canciones.some(function (c) { return c.id === id; })) continue;
      const c = { id: id, nombre: nombre, origen: 'propio', bytes: bytes, activo: true };
      agregarCancion(c);
      if (c.error) {
        // un archivo que no es un MIDI (o está dañado) ni se lista ni se guarda
        estado.canciones.splice(estado.canciones.indexOf(c), 1);
        ilegibles.push('«' + nombre + '»: ' + c.error);
        continue;
      }
      if (!c.analisis) fallidos++;
      else nuevos++;
      try {
        await BD.guardarMidi({ id: id, nombre: nombre, bytes: window.Comun.copiaBuffer(bytes) });
      } catch (e) { /* queda solo en esta sesión */ }
    }
    AppMusica.pintarLista();
    AppMusica.actualizarGenerador();
    if (nuevos || fallidos || ilegibles.length) {
      AppMusica.avisar((nuevos || fallidos ? nuevos + ' MIDI cargados' + (fallidos ? ', ' + fallidos + ' sin melodía reconocible (se pueden tocar tal cual)' : '') + '. ' : '') +
        (ilegibles.length ? 'No se pudo leer ' + ilegibles.slice(0, 3).join('; ') + (ilegibles.length > 3 ? ' (y ' + (ilegibles.length - 3) + ' más)' : '') + '.' : ''));
    }
  }

  /** Cambia la pista de melodía de una canción, la guarda y vuelve a analizarla. */
  /**
   * Fija la pista de melodía de una canción, la guarda y la vuelve a analizar, sin avisar ni repintar.
   * Devuelve false si esa pista no da una melodía que se pueda usar (queda la automática).
   */
  function fijarPista(c, clave) {
    c.pistaElegida = clave || null;
    if (clave) estado.pistas[c.id] = clave;
    else delete estado.pistas[c.id];
    c.analisis = A.analizar(c.midi, c.nombre, { melodia: c.pistaElegida });
    let valida = true;
    if (c.analisis && c.analisis.melodiaPedidaInvalida) {
      valida = false;
      c.pistaElegida = null;
      delete estado.pistas[c.id];
    }
    window.Almacen.guardarPistas(estado.pistas);
    return valida;
  }

  function elegirPista(c, clave) {
    const valida = fijarPista(c, clave);
    if (!valida) {
      AppMusica.avisar('Esa pista no tiene una melodía que se pueda usar: queda la automática.');
    } else if (c.analisis) {
      AppMusica.avisar('«' + c.nombre + '»: ' + (clave ? 'melodía elegida a mano (' + (clave === A.TODAS ? 'todas las pistas juntas' : 'pista ' + (Number(clave.split(':')[0]) + 1)) + ')' : 'melodía automática') + ', ' + c.analisis.frases.length + ' frases.');
    }
    AppMusica.pintarLista();
    AppMusica.actualizarGenerador();
  }

  Object.assign(AppMusica, {
    agregarCancion: agregarCancion,
    cancionesActivas: cancionesActivas,
    cargarBiblioteca: cargarBiblioteca,
    guardarApagados: guardarApagados,
    cargarArchivos: cargarArchivos,
    fijarPista: fijarPista,
    elegirPista: elegirPista,
  });
})();
