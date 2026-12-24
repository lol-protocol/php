/*
 * La elección de giro, velocidad e idioma de los nombres se recuerda en este navegador. Si el almacenamiento no está disponible
 * (modo privado, datos bloqueados), el visor funciona igual con los valores por defecto.
 * El almacenamiento se inyecta como una función que lo da (`() => window.localStorage`, que puede lanzar), así que
 * se prueba en Node con uno falso. Corre en el navegador (AstrosVisor.ajustesGuardados) y en Node (require).
 */
(function (raiz) {
  'use strict';

  const CLAVE_AJUSTES = 'astros3d.ajustes';

  function crearAjustesGuardados(obtenerAlmacenamiento) {
    function leer() {
      try {
        const crudo = obtenerAlmacenamiento().getItem(CLAVE_AJUSTES);
        return crudo ? JSON.parse(crudo) : null;
      } catch {
        return null;
      }
    }

    function guardar(estado) {
      try {
        obtenerAlmacenamiento().setItem(CLAVE_AJUSTES, JSON.stringify({ girando: estado.girando, velocidad: estado.velocidad, idioma: estado.idioma }));
      } catch {
        // sin almacenamiento: no pasa nada
      }
    }

    return { leer: leer, guardar: guardar };
  }

  const API = { CLAVE_AJUSTES: CLAVE_AJUSTES, crearAjustesGuardados: crearAjustesGuardados };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    (raiz.AstrosVisor = raiz.AstrosVisor || {}).ajustesGuardados = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
