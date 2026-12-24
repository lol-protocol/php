// Ayudantes del DOM de vista.html: crear elementos (HTML y SVG), tablas, selects, números y eventos. Sin dependencias.
(function (M) {
  'use strict';

  M.vistaDom = {
    // Los ayudantes del DOM; `IDIOMAS` es la lista [código, nombre, nombre propio, rtl] de la vista.
    crear: function (IDIOMAS) {
      var $ = function (id) { return document.getElementById(id); };
      var NS = 'http://www.w3.org/2000/svg';
      function conAtributos(e, atributos) {
        Object.keys(atributos || {}).forEach(function (k) { e.setAttribute(k, atributos[k]); });
        return e;
      }
      function h(tag, atributos) {
        var e = conAtributos(document.createElement(tag), atributos);
        var agregar = function (c) {
          if (Array.isArray(c)) c.forEach(agregar);
          else if (c !== null && c !== undefined && c !== false) e.appendChild(typeof c === 'object' ? c : document.createTextNode(String(c)));
        };
        for (var i = 2; i < arguments.length; i++) agregar(arguments[i]);
        return e;
      }
      function s(tag, atributos, texto) {
        var e = conAtributos(document.createElementNS(NS, tag), atributos);
        if (texto !== undefined) e.textContent = texto;
        return e;
      }
      function limpiar(e) { while (e.firstChild) e.removeChild(e.firstChild); return e; }
      function miles(n) { return String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, '\u00a0'); }
      function coma(n, decimales) { return n.toFixed(decimales).replace('.', ','); }
      function opcion(valor, texto) { return h('option', { value: valor }, texto); }
      // Agrega las opciones [valor, texto] a un <select> (por su id) o a un <optgroup>.
      function llenar(destino, opciones) {
        var e = typeof destino === 'string' ? $(destino) : destino;
        opciones.forEach(function (o) { e.appendChild(opcion(o[0], o[1])); });
      }
      // El número entero escrito en el campo `id` (NaN si está vacío o no es un número).
      function entero(id) { return parseInt($(id).value, 10); }
      function escuchar(ids, evento, funcion) { ids.forEach(function (id) { $(id).addEventListener(evento, funcion); }); }
      // `escuchar` y, además, pinta la sección una vez con lo que ya hay escrito.
      function activar(ids, evento, funcion) { escuchar(ids, evento, funcion); funcion(); }
      function vacio(texto, extra) { return h('p', Object.assign({ 'class': 'vacio' }, extra), texto); }
      // Una tabla con su cabecera: cada cabecera es un texto o [texto, clase]; `titulo` es un <caption> solo para lectores de pantalla.
      function tablaDe(cabeceras, cuerpo, atributos, titulo) {
        var ths = cabeceras.map(function (c) { return Array.isArray(c) ? h('th', { 'class': c[1] }, c[0]) : h('th', {}, c); });
        return h('table', atributos, titulo ? h('caption', { 'class': 'sr' }, titulo) : null, h('thead', {}, h('tr', {}, ths)), cuerpo);
      }
      function idiomaDe(codigo) { return IDIOMAS.filter(function (i) { return i[0] === codigo; })[0]; }

      return { $: $, conAtributos: conAtributos, h: h, s: s, limpiar: limpiar, miles: miles, coma: coma, opcion: opcion, llenar: llenar, entero: entero, escuchar: escuchar, activar: activar, vacio: vacio, tablaDe: tablaDe, idiomaDe: idiomaDe };
    },
  };

})(globalThis.MortalidadModulos = globalThis.MortalidadModulos || {});
