/*
 * Caché con tope y expulsión del menos usado (LRU). Función pura (sin DOM ni WebGL): corre en el navegador
 * y en Node, y se prueba en pruebas/cache.test.js.
 *
 * El visor guarda por astro varias texturas de la GPU (de 5 a 8 MB cada astro). Sin tope, recorrer los 52
 * astros las dejaba todas ocupadas para siempre. Al expulsar una entrada se llama a alExpulsar(clave, valor),
 * que es donde el visor libera las texturas.
 */
(function (raiz) {
  'use strict';

  function crearCacheLru(maximo, alExpulsar) {
    if (!(maximo >= 1)) throw new Error('El tope de la caché debe ser al menos 1.');
    const mapa = new Map();   // un Map recuerda el orden de inserción: la primera clave es la menos usada

    return {
      // Leer una entrada la marca como la más reciente.
      obtener: function (clave) {
        if (!mapa.has(clave)) return undefined;
        const valor = mapa.get(clave);
        mapa.delete(clave);
        mapa.set(clave, valor);
        return valor;
      },
      tiene: function (clave) {
        return mapa.has(clave);
      },
      poner: function (clave, valor) {
        if (mapa.has(clave)) mapa.delete(clave);
        mapa.set(clave, valor);
        while (mapa.size > maximo) {
          const primera = mapa.entries().next().value;
          mapa.delete(primera[0]);
          if (alExpulsar) alExpulsar(primera[0], primera[1]);
        }
      },
      // Vacía sin llamar a alExpulsar: para cuando los recursos ya no existen (contexto WebGL perdido).
      vaciar: function () {
        mapa.clear();
      },
      claves: function () {
        return Array.from(mapa.keys());
      },
      get tamano() {
        return mapa.size;
      }
    };
  }

  const API = { crearCacheLru: crearCacheLru };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    raiz.AstrosCache = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
