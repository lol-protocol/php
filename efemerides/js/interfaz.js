// Solo pinta (con js/interfaz/): la lógica (leer, validar, calcular, redactar) está en js/pagina.js, que se prueba en Node.
(function () {
  'use strict';
  var P = window.EfemeridesPagina;
  var CIELO = window.EfemeridesInterfazCielo;
  var NOMBRES = window.EfemeridesInterfazNombres;

  function $(id) { return document.getElementById(id); }

  P.MESES.forEach(function (m, i) {
    var o = document.createElement('option');
    o.value = String(i + 1);
    o.textContent = m;
    if (i === 0) o.selected = true;
    $('mes').appendChild(o);
  });

  /**
   * Lo escrito en un campo opcional. Si el navegador no lo entiende como número («14:30» en Firefox, «14e» en Chromium), su
   * `value` llega vacío, igual que si no se hubiera escrito nada: se devuelve ILEGIBLE para que calcular() avise.
   * @deprecated desde el 24 dic 2026: esos campos ya son de texto y `value` trae siempre lo escrito.
   */
  function escritoEn(id) {
    var campo = $(id);
    return campo.validity && campo.validity.badInput ? P.ILEGIBLE : campo.value;
  }

  function valores() {
    return {
      anio: $('anio').value, mes: $('mes').value, dia: $('dia').value, era: $('era').value, calendario: $('calendario').value,
      hora: escritoEn('hora'), zona: escritoEn('zona'), sistema: $('sistema').value,
      latitud: escritoEn('latitud'), longitud: escritoEn('longitud'), estiloAntiguo: $('estilo-antiguo').checked
    };
  }

  function actualizarNota() {
    var v = valores();
    $('nota-calendario').textContent = P.notaDelCalendario(v);
    var disponible = P.estiloAntiguoDisponible(v);
    $('estilo-antiguo').disabled = !disponible;
    $('estilo-antiguo-etiqueta').hidden = !disponible;
  }

  function celda(tipo, texto, clase) {
    var td = document.createElement(tipo);
    if (tipo === 'th') td.scope = 'row';
    if (clase) td.className = clase;
    td.textContent = texto;
    return td;
  }

  /** El nombre del astro, con el enlace a su ficha en 3D. Se abre en otra pestaña para no perder la fecha escrita. */
  function celdaDelAstro(f) {
    var th = celda('th', '');
    var a = document.createElement('a');
    a.href = f.enlace;
    a.target = '_blank';
    a.rel = 'noopener noreferrer';
    a.textContent = f.astro;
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

  function mostrar() {
    $('error').hidden = true;
    var r = P.calcular(valores());
    $('titulo').textContent = r.titulo;
    $('equivalente').textContent = r.equivalente;
    var cuerpos = $('cuerpos');
    cuerpos.textContent = '';
    r.filas.forEach(function (f) {
      var fila = document.createElement('tr');
      fila.appendChild(celdaDelAstro(f));
      var signo = celda('td', f.signos);
      if (f.aviso) {
        var aviso = document.createElement('span');
        aviso.className = 'cuspide';
        aviso.textContent = '⚠ ' + f.aviso;
        signo.appendChild(document.createElement('br'));
        signo.appendChild(aviso);
      }
      fila.appendChild(signo);
      fila.appendChild(celda('td', f.grado, 'num'));
      fila.appendChild(celda('td', f.longitud, 'num'));
      cuerpos.appendChild(fila);
    });
    NOMBRES.nombrar();
    $('luna').textContent = r.luna;
    $('sol').textContent = r.sol;
    $('sol').hidden = !r.sol;
    CIELO.pintar(r.cielo);
    $('resultado').hidden = false;
  }

  $('formulario').addEventListener('submit', function (ev) {
    ev.preventDefault();
    try { mostrar(); } catch (e) {
      $('resultado').hidden = true;
      CIELO.ocultar();
      $('error').textContent = e.message;
      $('error').hidden = false;
    }
  });
  ['anio', 'mes', 'dia', 'era', 'calendario'].forEach(function (id) { $(id).addEventListener('input', actualizarNota); });
  actualizarNota();
}());
