/*
 * Sesiones: Listas de reproducción: favoritos y MIDI «tal cual», en orden o al azar.
 *
 * Lógica pura (navegador y Node), sin DOM ni almacenamiento. sesiones.js junta todas las piezas
 * y expone la API pública (ver ese archivo).
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { MAX, limpiarTexto, nuevoId } = enNode ? require('./sesiones-saneado.js') : raiz.SesionesSaneado;
  const { acotar } = enNode ? require('./utilidades.js') : raiz.Utilidades;

  /** Una lista saneada, o null. Un elemento es {tipo: 'favorito', ref, minutos} o {tipo: 'midi', ref}. */
  function validarLista(l) {
    if (!l || typeof l !== 'object') return null;
    const id = limpiarTexto(l.id, 80);
    if (!id) return null;
    const items = [];
    for (const it of Array.isArray(l.items) ? l.items : []) {
      if (!it || typeof it !== 'object' || typeof it.ref !== 'string' || !it.ref || it.ref.length > 300) continue;
      if (it.tipo === 'favorito') items.push({ tipo: 'favorito', ref: it.ref, minutos: acotar(Math.round(Number(it.minutos) || 5), 1, MAX.minutos) });
      else if (it.tipo === 'midi') items.push({ tipo: 'midi', ref: it.ref });
      if (items.length >= MAX.itemsLista) break;
    }
    return { id: id, nombre: limpiarTexto(l.nombre, MAX.nombre, 'Sin nombre'), modo: l.modo === 'aleatorio' ? 'aleatorio' : 'orden', repetir: l.repetir === true, items: items };
  }

  function crearLista(nombre, existentes, ahora) {
    return validarLista({ id: nuevoId('l', existentes, ahora), nombre: nombre, modo: 'orden', repetir: false, items: [] });
  }

  function agregarItem(lista, item) {
    if (lista.items.length >= MAX.itemsLista) return lista;
    const v = validarLista({ id: lista.id, items: [item] }).items[0];
    return v ? Object.assign({}, lista, { items: lista.items.concat([v]) }) : lista;
  }

  function quitarItem(lista, indice) {
    return Object.assign({}, lista, { items: lista.items.filter(function (_, i) { return i !== indice; }) });
  }

  function moverItem(lista, indice, delta) {
    const j = indice + delta;
    if (indice < 0 || indice >= lista.items.length || j < 0 || j >= lista.items.length) return lista;
    const items = lista.items.slice();
    const t = items[indice];
    items[indice] = items[j];
    items[j] = t;
    return Object.assign({}, lista, { items: items });
  }

  /**
   * Siguiente elemento a tocar. rep es el estado de la reproducción ({indice, jugados}), que
   * se modifica. En orden: el que sigue, y al final vuelve al primero si se repite. Al azar:
   * uno de los que aún no sonaron en esta vuelta; al agotarse, otra vuelta si se repite
   * (sin empezar por el último que sonó). Devuelve el índice o null si la lista terminó.
   */
  function siguiente(lista, rep, azar) {
    const n = lista.items.length;
    if (!n) return null;
    if (lista.modo === 'orden') {
      let i = rep.indice + 1;
      if (i >= n) {
        if (!lista.repetir) return null;
        i = 0;
      }
      rep.indice = i;
      return i;
    }
    let quedan = [];
    for (let i = 0; i < n; i++) if (rep.jugados.indexOf(i) < 0) quedan.push(i);
    if (!quedan.length) {
      if (!lista.repetir) return null;
      const ultimo = rep.indice;
      rep.jugados = [];
      quedan = [];
      for (let i = 0; i < n; i++) if (n === 1 || i !== ultimo) quedan.push(i);
    }
    const i = quedan[Math.floor((azar || Math.random)() * quedan.length)];
    rep.jugados.push(i);
    rep.indice = i;
    return i;
  }

  function nuevaReproduccion() {
    return { indice: -1, jugados: [] };
  }

  /**
   * Cada elemento de la lista con lo que hace falta para tocarlo: {item, ok, motivo, favorito,
   * cancion, minutos}. Un favorito borrado o un MIDI que ya no está dan ok: false con su motivo.
   * canciones: [{id, nombre, tieneMidi}].
   */
  function resolverItems(lista, favoritos, canciones) {
    return lista.items.map(function (item) {
      if (item.tipo === 'favorito') {
        const f = favoritos.find(function (x) { return x.id === item.ref; });
        return f ? { item: item, ok: true, favorito: f, minutos: item.minutos } : { item: item, ok: false, motivo: 'el favorito ya no existe' };
      }
      const c = canciones.find(function (x) { return x.id === item.ref; });
      if (!c) return { item: item, ok: false, motivo: 'el MIDI ya no está en la biblioteca' };
      if (c.tieneMidi === false) return { item: item, ok: false, motivo: 'el MIDI no se pudo leer' };
      return { item: item, ok: true, cancion: c };
    });
  }

  const API = {
    validarLista: validarLista,
    crearLista: crearLista,
    agregarItem: agregarItem,
    quitarItem: quitarItem,
    moverItem: moverItem,
    siguiente: siguiente,
    nuevaReproduccion: nuevaReproduccion,
    resolverItems: resolverItems,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.SesionesListas = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
