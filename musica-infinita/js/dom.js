/*
 * Opciones de los desplegables, que arman varios paneles.
 *
 * Solo navegador, sin dependencias. En index.html va junto a comun.js, antes de quien lo usa.
 */
(function (raiz) {
  'use strict';

  /** Una <option> con ese valor y ese texto. */
  function opcion(valor, texto) {
    const o = raiz.document.createElement('option');
    o.value = valor;
    o.textContent = texto;
    return o;
  }

  /** Agrega al desplegable (o a un grupo) una opción por elemento; valor y texto salen de las funciones dadas. */
  function agregarOpciones(sel, elementos, valor, texto) {
    for (const x of elementos) sel.append(opcion(valor(x), texto(x)));
  }

  raiz.Dom = { opcion: opcion, agregarOpciones: agregarOpciones };
})(window);
