/*
 * Sesiones: Historial: lo que sonó, agrupado por «corrida» (una semilla con su configuración).
 *
 * Lógica pura (navegador y Node), sin DOM ni almacenamiento. sesiones.js junta todas las piezas
 * y expone la API pública (ver ese archivo).
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { MAX, limpiarTexto, sanearAjustes, mismosAjustes, mismasCanciones, sanearCanciones, sanearPistas, mismasPistas, nuevoId } = enNode ? require('./sesiones-saneado.js') : raiz.SesionesSaneado;

  /**
   * Anota una sección que empezó a sonar. conf: {semilla, ajustes, canciones, generador};
   * info: el aviso de sección del generador. La misma semilla seguida es la misma corrida
   * (si cambiaron los ajustes o las canciones, la corrida queda «con cambios en vivo» y toma
   * la configuración nueva); otra semilla abre una corrida nueva. Devuelve la lista nueva.
   */
  function registrarSeccion(historial, conf, info, ahora) {
    const hora = new Date(ahora == null ? Date.now() : ahora).toISOString();
    const lista = historial.slice();
    const ultima = lista[lista.length - 1];
    const citas = info && info.material === 'cita' && info.cancion ? [info.cancion] : [];
    const estilos = info && info.estilo ? [info.estilo] : [];
    if (ultima && ultima.semilla === conf.semilla) {
      const e = Object.assign({}, ultima);
      if (!mismosAjustes(e.ajustes, conf.ajustes) || !mismasCanciones(e.canciones, conf.canciones) || !mismasPistas(e.pistas, conf.pistas)) {
        e.limpia = false;
        e.ajustes = Object.assign({}, conf.ajustes);
        e.canciones = conf.canciones.slice();
        e.pistas = Object.assign({}, conf.pistas);
      }
      e.hasta = hora;
      e.secciones = Math.max(e.secciones, info && info.seccion ? info.seccion : 0);
      e.bloques = e.bloques + 1;
      e.estilos = union(e.estilos, estilos, MAX.estilosPorCorrida);
      e.citas = union(e.citas, citas, MAX.citasPorCorrida);
      lista[lista.length - 1] = e;
      return lista;
    }
    lista.push({
      id: nuevoId('h', lista, ahora),
      semilla: conf.semilla,
      ajustes: Object.assign({}, conf.ajustes),
      canciones: conf.canciones.slice(),
      pistas: Object.assign({}, conf.pistas),
      generador: conf.generador,
      limpia: true,
      desde: hora,
      hasta: hora,
      secciones: info && info.seccion ? info.seccion : 1,
      bloques: 1,
      estilos: estilos.slice(),
      citas: citas.slice(),
    });
    return lista.slice(-MAX.historial);
  }

  function union(a, b, max) {
    const out = a.slice();
    for (const x of b) if (out.indexOf(x) < 0 && out.length < max) out.push(x);
    return out;
  }

  /** Una corrida del historial saneada (viene del almacenamiento del navegador), o null. */
  function validarCorrida(h, opciones) {
    if (!h || typeof h !== 'object') return null;
    const semilla = limpiarTexto(h.semilla, MAX.semilla);
    const id = limpiarTexto(h.id, 80);
    if (!semilla || !id) return null;
    const lista = function (l, max) { return Array.isArray(l) ? l.slice(0, max).map(function (x) { return limpiarTexto(x, 120); }).filter(Boolean) : []; };
    return {
      id: id,
      semilla: semilla,
      ajustes: sanearAjustes(h.ajustes, opciones),
      canciones: sanearCanciones(h.canciones),
      pistas: sanearPistas(h.pistas),
      generador: Number.isFinite(Number(h.generador)) ? Number(h.generador) : 0,
      limpia: h.limpia !== false,
      desde: typeof h.desde === 'string' ? h.desde.slice(0, 40) : '',
      hasta: typeof h.hasta === 'string' ? h.hasta.slice(0, 40) : '',
      secciones: Math.max(0, Math.floor(Number(h.secciones)) || 0),
      bloques: Math.max(0, Math.floor(Number(h.bloques)) || 0),
      estilos: lista(h.estilos, MAX.estilosPorCorrida),
      citas: lista(h.citas, MAX.citasPorCorrida),
    };
  }

  /** Cuánto duró una corrida, en segundos (de su primera a su última sección anotadas). */
  function duracionCorrida(h) {
    const a = Date.parse(h.desde);
    const b = Date.parse(h.hasta);
    return Number.isFinite(a) && Number.isFinite(b) && b >= a ? Math.round((b - a) / 1000) : 0;
  }

  const API = {
    registrarSeccion: registrarSeccion,
    validarCorrida: validarCorrida,
    duracionCorrida: duracionCorrida,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.SesionesHistorial = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
