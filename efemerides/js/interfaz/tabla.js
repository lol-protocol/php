// Pinta la tabla de astros: una fila por astro, con el enlace a su ficha, su signo, el aviso de cúspide y los grados.
(function () {
  'use strict';

  var E = window.EfemeridesInterfazElementos;
  var celda = E.crear;

  /** El nombre del astro, con el enlace a su ficha en 3D. Se abre en otra pestaña para no perder la fecha escrita. */
  function celdaDelAstro(f) {
    var th = E.encabezadoDeFila('');
    var a = celda('a', f.astro);
    a.href = f.enlace;
    a.target = '_blank';
    a.rel = 'noopener noreferrer';
    a.dataset.id = f.id;
    a.dataset.espanol = f.astro;
    th.appendChild(a);
    th.appendChild(celda('bdi', '')); // el nombre en español, si se elige otro idioma (js/interfaz/nombres.js)
    if (f.movimiento) {
      th.appendChild(document.createTextNode(' '));
      th.appendChild(celda('span', f.movimiento, 'movimiento'));
    }
    return th;
  }

  function celdaDelSigno(f) {
    var td = celda('td', f.signos);
    if (f.aviso) {
      td.appendChild(document.createElement('br'));
      td.appendChild(celda('span', '⚠ ' + f.aviso, 'cuspide'));
    }
    return td;
  }

  /** Las filas que redacta js/pagina/calcular.js, en el cuerpo de la tabla (sustituyen a las anteriores). */
  function pintar(cuerpo, filas) {
    cuerpo.textContent = '';
    filas.forEach(function (f) {
      var fila = document.createElement('tr');
      fila.appendChild(celdaDelAstro(f));
      fila.appendChild(celdaDelSigno(f));
      fila.appendChild(celda('td', f.grado, 'num'));
      fila.appendChild(celda('td', f.longitud, 'num'));
      cuerpo.appendChild(fila);
    });
  }

  window.EfemeridesInterfazTabla = { pintar: pintar };
}());
