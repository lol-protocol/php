// Crear elementos con texto (nunca con HTML) para las tablas, las listas y los selectores de la página.
(function () {
  'use strict';

  /** Un elemento con su texto y, si se da, su clase. */
  function crear(etiqueta, texto, clase) {
    var elemento = document.createElement(etiqueta);
    if (clase) elemento.className = clase;
    elemento.textContent = texto;
    return elemento;
  }

  /** La celda `th` que encabeza una fila. */
  function encabezadoDeFila(texto) {
    var th = crear('th', texto);
    th.scope = 'row';
    return th;
  }

  /** Una opción de un <select>. */
  function opcion(valor, texto) {
    var o = crear('option', texto);
    o.value = valor;
    return o;
  }

  window.EfemeridesInterfazElementos = { crear: crear, encabezadoDeFila: encabezadoDeFila, opcion: opcion };
}());
