// La página vista.html: cada sección lee de Mortalidad (js/mortalidad.js) y pinta con el DOM, sin dependencias.
// Las secciones y los ayudantes están en js/vista/ (el orden, en js/vista/modulos.json); este archivo las arma y las llama.
// vista_html.py incrusta este archivo en vista_plantilla.html y llama a iniciarVista con las tablas y los idiomas.
// Como va dentro de un <script>, no puede llevar la etiqueta que lo cierra ni las marcas de la plantilla.
function iniciarVista(T, IDIOMAS) {
  'use strict';
  var V = globalThis.MortalidadModulos;
  var dom = V.vistaDom.crear(IDIOMAS);
  var paises = T.paises.filas.map(function (f) { return [f[0], f[1]]; }).sort(function (a, b) { return a[1].localeCompare(b[1], 'es'); });
  // Causas que se muestran detrás de un aviso (los datos y las consultas no cambian; es solo la vista). Ver PRIVACIDAD.md, §3.7.
  var DELICADAS = { suicidio: 1, locura: 1, sifilis: 1, lepra: 1, muerte_de_parto: 1, fiebre_puerperal: 1 };
  // Lo que comparten las secciones (js/vista/): las consultas, los datos, los ayudantes del DOM y los gráficos.
  var ctx = Object.assign({
    m: Mortalidad.crear(T),
    T: T,
    IDIOMAS: IDIOMAS,
    // ¿La causa se muestra detrás de un aviso?
    esDelicada: function (causaId) { return DELICADAS[causaId] === 1; },
    // Llena el <select> `id` con la opción `primera` (sin valor) y los países por nombre.
    llenarPaises: function (id, primera) { dom.llenar(id, [['', primera]].concat(paises)); },
    opcionesDeIdioma: IDIOMAS.map(function (i) { return [i[0], i[1] + ' (' + i[2] + ')']; }),
  }, dom, V.vistaGrafico.crear(dom));
  var $ = dom.$;

  var secciones = ['causas', 'epidemias', 'esperanza', 'muertes', 'londres', 'inglaterra', 'revision'];
  function mostrar(nombre) {
    secciones.forEach(function (x) { $(x).hidden = x !== nombre; });
    Array.prototype.forEach.call(document.querySelectorAll('nav button'), function (b) {
      b.setAttribute('aria-pressed', String(b.getAttribute('data-seccion') === nombre));
    });
    if (location.hash !== '#' + nombre) history.replaceState(null, '', '#' + nombre);
  }
  function navegacion() {
    Array.prototype.forEach.call(document.querySelectorAll('nav button'), function (b) {
      b.addEventListener('click', function () { mostrar(b.getAttribute('data-seccion')); });
    });
  }

  navegacion();
  V.vistaCausas(ctx);
  V.vistaEpidemias(ctx);
  V.vistaEsperanza(ctx);
  V.vistaMuertes(ctx);
  V.vistaSeries(ctx);
  V.vistaRevision(ctx);
  var inicial = location.hash.slice(1);
  if (secciones.indexOf(inicial) >= 0) mostrar(inicial);
}
