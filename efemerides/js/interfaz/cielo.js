// Pinta las listas de lunas, solsticios y equinoccios, y ángulos. Los textos ya vienen redactados de js/pagina/cielo.js.
(function () {
  'use strict';

  function $(id) { return document.getElementById(id); }

  function pintarLista(id, textos) {
    $(id).replaceChildren.apply($(id), textos.map(function (texto) {
      var elemento = document.createElement('li');
      elemento.textContent = texto;
      return elemento;
    }));
  }

  window.EfemeridesInterfazCielo = {
    pintar: function (cielo) {
      pintarLista('lunas', cielo.lunas);
      pintarLista('eclipses', cielo.eclipses);
      $('titulo-estaciones').textContent = cielo.tituloDeEstaciones;
      pintarLista('estaciones', cielo.estaciones);
      pintarLista('angulos', cielo.angulos.length ? cielo.angulos : ['Ninguna pareja.']);
      $('nota-angulos').textContent = cielo.notaDeAngulos;
      $('cielo').hidden = false;
    },
    ocultar: function () { $('cielo').hidden = true; }
  };
}());
