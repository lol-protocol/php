/*
 * Sesiones: Favoritos: una semilla con sus ajustes y las canciones en uso.
 *
 * Lógica pura (navegador y Node), sin DOM ni almacenamiento. sesiones.js junta todas las piezas
 * y expone la API pública (ver ese archivo).
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { MAX, limpiarTexto, sanearAjustes, sanearCanciones, sanearPistas, mismaConfiguracion, nuevoId } = enNode ? require('./sesiones-saneado.js') : raiz.SesionesSaneado;

  /** Un favorito saneado, o null si no sirve (sin id, sin semilla o con una versión que no es número). */
  function validarFavorito(f, opciones) {
    if (!f || typeof f !== 'object') return null;
    const id = limpiarTexto(f.id, 80);
    const semilla = limpiarTexto(f.semilla, MAX.semilla);
    if (!id || !semilla) return null;
    return {
      id: id,
      nombre: limpiarTexto(f.nombre, MAX.nombre, 'Sin nombre'),
      semilla: semilla,
      ajustes: sanearAjustes(f.ajustes, opciones),
      canciones: sanearCanciones(f.canciones),
      pistas: sanearPistas(f.pistas),
      generador: Number.isFinite(Number(f.generador)) ? Number(f.generador) : 0,
      creado: typeof f.creado === 'string' ? f.creado.slice(0, 40) : '',
    };
  }

  /**
   * Crea un favorito nuevo con la semilla, los ajustes y las canciones dadas. datos:
   * {nombre, semilla, ajustes, canciones, generador, ahora (milisegundos)}.
   */
  function crearFavorito(datos, existentes, opciones) {
    const ahora = datos.ahora == null ? Date.now() : datos.ahora;
    return validarFavorito({
      id: nuevoId('f', existentes, ahora),
      nombre: datos.nombre,
      semilla: datos.semilla,
      ajustes: datos.ajustes,
      canciones: datos.canciones,
      pistas: datos.pistas,
      generador: datos.generador,
      creado: new Date(ahora).toISOString(),
    }, opciones);
  }

  /**
   * Agrega un favorito a la lista (sin repetir una configuración que ya está) y respeta el tope.
   * Devuelve {lista, duplicado: el favorito existente o null, lleno: bool}.
   */
  function agregarFavorito(lista, f) {
    const igual = lista.find(function (x) { return mismaConfiguracion(x, f); });
    if (igual) return { lista: lista, duplicado: igual, lleno: false };
    if (lista.length >= MAX.favoritos) return { lista: lista, duplicado: null, lleno: true };
    return { lista: lista.concat([f]), duplicado: null, lleno: false };
  }

  function renombrarFavorito(lista, id, nombre) {
    return lista.map(function (f) { return f.id === id ? Object.assign({}, f, { nombre: limpiarTexto(nombre, MAX.nombre, f.nombre) }) : f; });
  }

  /** Quita un favorito, y de las listas, sus apariciones (que ya no apuntan a nada). */
  function quitarFavorito(favoritos, listas, id) {
    return {
      favoritos: favoritos.filter(function (f) { return f.id !== id; }),
      listas: listas.map(function (l) {
        return Object.assign({}, l, { items: l.items.filter(function (it) { return !(it.tipo === 'favorito' && it.ref === id); }) });
      }),
    };
  }

  const API = {
    validarFavorito: validarFavorito,
    crearFavorito: crearFavorito,
    agregarFavorito: agregarFavorito,
    renombrarFavorito: renombrarFavorito,
    quitarFavorito: quitarFavorito,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.SesionesFavoritos = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
