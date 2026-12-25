// Solo pinta (con js/interfaz/): la lógica (leer, validar, calcular, redactar) está en js/pagina.js, que se prueba en Node.
(function () {
  'use strict';
  var P = window.EfemeridesPagina;
  var CIELO = window.EfemeridesInterfazCielo;
  var TABLA = window.EfemeridesInterfazTabla;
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

  function mostrar() {
    $('error').hidden = true;
    var r = P.calcular(valores());
    $('titulo').textContent = r.titulo;
    $('equivalente').textContent = r.equivalente;
    TABLA.pintar($('cuerpos'), r.filas);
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
