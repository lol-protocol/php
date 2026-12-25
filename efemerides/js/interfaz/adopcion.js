// Pinta, al cargar, la tabla de desde cuándo rige el gregoriano en cada lugar. Si faltan sus datos, la sección no se muestra.
(function () {
  'use strict';
  var datos = window.EfemeridesAdopcion;
  var seccion = document.getElementById('adopcion');
  if (!datos || !seccion) return;

  function agregar(padre, etiqueta, texto) {
    var elemento = document.createElement(etiqueta);
    elemento.textContent = texto;
    padre.appendChild(elemento);
    return elemento;
  }

  var cuerpo = document.getElementById('adopcion-filas');
  window.EfemeridesPaginaModulos.adopcion.filasDeAdopcion(datos).forEach(function (f) {
    var fila = agregar(cuerpo, 'tr', '');
    var lugar = agregar(fila, 'th', f.lugar);
    lugar.scope = 'row';
    if (f.nota) agregar(lugar, 'span', f.nota).className = 'nota-lugar';
    agregar(fila, 'td', f.antes);
    agregar(fila, 'td', f.primero);
  });
  document.getElementById('adopcion-aviso').textContent = datos.aviso;
  seccion.hidden = false;
}());
