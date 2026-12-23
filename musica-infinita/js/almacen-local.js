/*
 * Almacenamiento en el navegador: localStorage para los ajustes, los ajustes de la MilkDrop,
 * las pistas de melodía elegidas, las canciones apagadas y las sesiones. Nada sale del
 * navegador. Solo navegador. Parte del almacén (ver almacen.js): se carga antes de él.
 */
(function (raiz) {
  'use strict';

  function guardarAjustes(ajustes) {
    try {
      raiz.localStorage.setItem('musica-infinita:ajustes', JSON.stringify(ajustes));
    } catch (e) { /* sin almacenamiento */ }
  }

  function cargarAjustes(ajustes) {
    try {
      const d = JSON.parse(raiz.localStorage.getItem('musica-infinita:ajustes') || '{}');
      if (!d || typeof d !== 'object' || Array.isArray(d)) return;
      // solo los ajustes que existen, y del mismo tipo que el de siempre (quien llama valida el rango)
      for (const k of Object.keys(ajustes)) {
        if (!Object.prototype.hasOwnProperty.call(d, k)) continue;
        const por = ajustes[k];
        const v = d[k];
        if (por === null ? (typeof v === 'boolean' || v === null) : typeof v === typeof por && (typeof v !== 'number' || Number.isFinite(v))) ajustes[k] = v;
      }
    } catch (e) { /* ajustes dañados o sin almacenamiento: los de siempre */ }
  }

  /** Los ajustes propios de la MilkDrop (una lista de objetos ya validados al leerlos). */
  function guardarPresets(lista) {
    try {
      raiz.localStorage.setItem('musica-infinita:presets', JSON.stringify(lista));
    } catch (e) { /* sin almacenamiento */ }
  }

  function cargarPresets() {
    try {
      const l = JSON.parse(raiz.localStorage.getItem('musica-infinita:presets') || '[]');
      return Array.isArray(l) ? l : [];
    } catch (e) {
      return [];
    }
  }

  /** La pista de melodía que la persona eligió en cada MIDI: {idDeLaCanción: clave}. Solo claves bien formadas. */
  function guardarPistas(mapa) {
    try {
      raiz.localStorage.setItem('musica-infinita:pistas', JSON.stringify(mapa));
    } catch (e) { /* sin almacenamiento */ }
  }

  function cargarPistas() {
    const out = {};
    try {
      const d = JSON.parse(raiz.localStorage.getItem('musica-infinita:pistas') || '{}');
      for (const id of Object.keys(d || {})) {
        if (typeof d[id] === 'string' && (d[id] === 'todas' || /^\d{1,4}:\d{1,2}$/.test(d[id]))) out[id] = d[id];
      }
    } catch (e) { /* datos dañados: ninguna elección */ }
    return out;
  }

  /** Los MIDI que la persona apagó: una lista de ids (o null si nunca eligió, o si está dañada). */
  function cargarApagados() {
    try {
      const l = JSON.parse(raiz.localStorage.getItem('musica-infinita:apagados'));
      return Array.isArray(l) ? l.filter(function (x) { return typeof x === 'string'; }) : null;
    } catch (e) {
      return null;
    }
  }

  function guardarApagados(ids) {
    try {
      raiz.localStorage.setItem('musica-infinita:apagados', JSON.stringify(ids));
    } catch (e) { /* sin almacenamiento */ }
  }

  /** Favoritos, listas e historial en bruto: quien los lee los sanea (sesiones.js). */
  function guardarSesiones(datos) {
    try {
      raiz.localStorage.setItem('musica-infinita:sesiones', JSON.stringify(datos));
      return true;
    } catch (e) {
      return false;
    }
  }

  function cargarSesiones() {
    try {
      const d = JSON.parse(raiz.localStorage.getItem('musica-infinita:sesiones') || '{}');
      return d && typeof d === 'object' ? d : {};
    } catch (e) {
      return {};
    }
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
