// El selector «Nombres en»: escribe el nombre de cada astro de la tabla en el idioma elegido, con el español al lado. Los nombres y
// cómo se eligen son los de ../astros-3d/ (ASTROS_NOMBRES y AstrosNombres); si esa carpeta no está, el selector no aparece y todo
// queda en español. El idioma no se guarda: esta página no guarda nada.
(function () {
  'use strict';
  var DATOS = window.ASTROS_NOMBRES;
  var NOMBRES = window.AstrosNombres;
  var selector = document.getElementById('idioma');

  /** Cada enlace con `data-id` y `data-espanol`: su texto en el idioma elegido, y detrás «(Mercurio)» si no es el español. */
  function nombrar() {
    if (!DATOS || !NOMBRES) return;
    var idioma = NOMBRES.idiomaValido(selector.value, DATOS);
    document.querySelectorAll('#cuerpos a[data-id]').forEach(function (enlace) {
      var espanol = enlace.dataset.espanol;
      var nombre = NOMBRES.nombreEn({ id: enlace.dataset.id, nombre: espanol }, idioma, DATOS);
      enlace.textContent = nombre.texto;
      enlace.lang = nombre.lang;
      enlace.nextElementSibling.textContent = nombre.texto === espanol ? '' : ' (' + espanol + ')';
    });
  }

  if (DATOS && NOMBRES) {
    Object.keys(DATOS.idiomas).forEach(function (codigo) {
      var opcion = document.createElement('option');
      opcion.value = codigo;
      opcion.lang = codigo;
      opcion.textContent = DATOS.idiomas[codigo];
      selector.appendChild(opcion);
    });
    selector.value = NOMBRES.IDIOMA_POR_DEFECTO;
    selector.addEventListener('change', nombrar);
    document.getElementById('idioma-campo').hidden = false;
  }

  window.EfemeridesInterfazNombres = { nombrar: nombrar };
}());
