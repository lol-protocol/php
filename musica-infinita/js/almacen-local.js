/*
 * Almacenamiento en el navegador: localStorage para los ajustes, los ajustes de la MilkDrop,
 * las pistas de melodía elegidas, las canciones apagadas y las sesiones. Nada sale del
 * navegador. Solo navegador. Parte del almacén (ver almacen.js): se carga antes de él.
 */
(function (raiz) {
  'use strict';

  const CLAVE = 'musica-infinita:';

  /** Guarda un valor como JSON; false si no hay almacenamiento o no cabe. */
  function escribir(nombre, valor) {
    try {
      raiz.localStorage.setItem(CLAVE + nombre, JSON.stringify(valor));
      return true;
    } catch (e) {
      return false;
    }
  }

  /** Lo guardado con ese nombre; null si no hay, está dañado o no hay almacenamiento. */
  function leer(nombre) {
    try {
      return JSON.parse(raiz.localStorage.getItem(CLAVE + nombre));
    } catch (e) {
      return null;
    }
  }

  const esObjeto = function (d) { return !!d && typeof d === 'object' && !Array.isArray(d); };

  function guardarAjustes(ajustes) { escribir('ajustes', ajustes); }

  function cargarAjustes(ajustes) {
    const d = leer('ajustes');
    if (!esObjeto(d)) return;
    // solo los ajustes que existen, y del mismo tipo que el de siempre (quien llama valida el rango)
    for (const k of Object.keys(ajustes)) {
      if (!Object.prototype.hasOwnProperty.call(d, k)) continue;
      const por = ajustes[k];
      const v = d[k];
      if (por === null ? (typeof v === 'boolean' || v === null) : typeof v === typeof por && (typeof v !== 'number' || Number.isFinite(v))) ajustes[k] = v;
    }
  }

  /** Los ajustes propios de la MilkDrop (una lista de objetos ya validados al leerlos). */
  function guardarPresets(lista) { return escribir('presets', lista); }

  function cargarPresets() {
    const l = leer('presets');
    return Array.isArray(l) ? l : [];
  }

  /** La pista de melodía que la persona eligió en cada MIDI: {idDeLaCanción: clave}. Solo claves bien formadas. */
  function guardarPistas(mapa) { escribir('pistas', mapa); }

  function cargarPistas() {
    const d = leer('pistas');
    const out = {};
    for (const id of Object.keys(d || {})) if (raiz.Comun.esClaveDePista(d[id])) out[id] = d[id];
    return out;
  }

  /** Los MIDI que la persona apagó: una lista de ids (o null si nunca eligió, o si está dañada). */
  function cargarApagados() {
    const l = leer('apagados');
    return Array.isArray(l) ? l.filter(function (x) { return typeof x === 'string'; }) : null;
  }

  function guardarApagados(ids) { escribir('apagados', ids); }

  /** Favoritos, listas e historial en bruto: quien los lee los sanea (sesiones.js). */
  function guardarSesiones(datos) { return escribir('sesiones', datos); }

  function cargarSesiones() {
    const d = leer('sesiones');
    return d && typeof d === 'object' ? d : {};
  }

  raiz.AlmacenLocal = {
    guardarAjustes: guardarAjustes,
    cargarAjustes: cargarAjustes,
    guardarPresets: guardarPresets,
    cargarPresets: cargarPresets,
    guardarPistas: guardarPistas,
    cargarApagados: cargarApagados,
    guardarApagados: guardarApagados,
    cargarPistas: cargarPistas,
    guardarSesiones: guardarSesiones,
    cargarSesiones: cargarSesiones,
  };
})(window);
