/*
 * Ayudas del panel de sesiones: fechas, duraciones y piezas de la lista (botón, fila, celda).
 *
 * Solo navegador. Parte del panel de sesiones (ver panel-sesiones.js): se carga antes de él.
 */
(function (raiz) {
  'use strict';

  const G = raiz.Generador;

  const fecha = function (iso) {
    const d = new Date(iso);
    if (isNaN(d)) return '';
    const p = function (n) { return String(n).padStart(2, '0'); };
    return d.getDate() + '/' + (d.getMonth() + 1) + ' ' + p(d.getHours()) + ':' + p(d.getMinutes());
  };
  const duracion = function (seg) {
    return seg >= 3600 ? Math.floor(seg / 3600) + ' h ' + Math.floor((seg % 3600) / 60) + ' min' : seg >= 60 ? Math.floor(seg / 60) + ' min' : seg + ' s';
  };
  function boton(texto, titulo, fn) {
    const b = document.createElement('button');
    b.textContent = texto;
    b.title = titulo;
    b.addEventListener('click', fn);
    return b;
  }
  function fila(clase) {
    const li = document.createElement('li');
    if (clase) li.className = clase;
    return li;
  }
  function celda(clase, texto, titulo) {
    const s = document.createElement('span');
    s.className = clase;
    s.textContent = texto;
    if (titulo) s.title = titulo;
    return s;
  }

  function nombreEstilo(k) {
    return k === 'auto' ? 'automático' : G.ESTILOS[k] ? G.ESTILOS[k].nombre : k;
  }

  raiz.PanelSesionesAyudas = { fecha: fecha, duracion: duracion, boton: boton, fila: fila, celda: celda, nombreEstilo: nombreEstilo };
})(window);
