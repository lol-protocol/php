// Pinta, al cargar, la tabla de desde cuándo rige el gregoriano en cada lugar. Si faltan sus datos, la sección no se muestra.
(function () {
  'use strict';
  var datos = window.EfemeridesAdopcion;
  var seccion = document.getElementById('adopcion');
  if (!datos || !seccion) return;

  var E = window.EfemeridesInterfazElementos;

  var cuerpo = document.getElementById('adopcion-filas');
  window.EfemeridesPaginaModulos.adopcion.filasDeAdopcion(datos).forEach(function (f) {
    var lugar = E.encabezadoDeFila(f.lugar);
    if (f.nota) lugar.appendChild(E.crear('span', f.nota, 'nota-lugar'));
    var fila = E.crear('tr', '');
    fila.append(lugar, E.crear('td', f.antes), E.crear('td', f.primero));
    cuerpo.appendChild(fila);
  });
  document.getElementById('adopcion-aviso').textContent = datos.aviso;
  seccion.hidden = false;
}());
