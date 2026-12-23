// La sección «Epidemias» de vista.html: epidemias por año, región y país.
(function (M) {
  'use strict';

  M.vistaEpidemias = function (ctx) {
    var m = ctx.m, $ = ctx.$, h = ctx.h, limpiar = ctx.limpiar, miles = ctx.miles, llenar = ctx.llenar, entero = ctx.entero,
        escuchar = ctx.escuchar, vacio = ctx.vacio, tablaDe = ctx.tablaDe, llenarPaises = ctx.llenarPaises;
    function seccionEpidemias() {
      llenarPaises('epi-pais', '(todos)');
      llenar('epi-region', [['', '(todas)']].concat(Mortalidad.REGIONES.map(function (r) { return [r, r]; })));
      function epidemias() {
        var anio = entero('epi-anio');
        var salida = limpiar($('epi-resultado'));
        if (isNaN(anio)) { salida.appendChild(vacio('Escribe un año.')); return; }
        var r = m.epidemiasEn(anio, $('epi-region').value || null, $('epi-pais').value || null);
        if (!r.length) { salida.appendChild(vacio('Ninguna epidemia de la lista cubre ese año y ese lugar.')); return; }
        var cuerpo = h('tbody');
        r.forEach(function (e) {
          var anios = e.hasta === '' ? e.desde + '–…' : (e.desde === e.hasta ? e.desde : e.desde + '–' + e.hasta);
          var muertes = e.muertes_min ? (e.muertes_min === e.muertes_max ? miles(e.muertes_min) : miles(e.muertes_min) + '–' + miles(e.muertes_max)) : '';
          var texto = [muertes, e.mortalidad].filter(Boolean).join(': ');
          cuerpo.appendChild(h('tr', {}, h('td', {}, anios), h('td', {}, e.nombre), h('td', {}, e.paises.length ? e.paises.join(', ') : e.regiones.join(', ')), h('td', {}, texto), h('td', {}, h('span', { 'class': 'etiqueta' }, e.confianza), h('span', { 'class': 'etiqueta' }, e.estado))));
        });
        salida.appendChild(tablaDe(['Años', 'Epidemia', 'Dónde', 'Muertes', 'Confianza · estado'], cuerpo));
      }
      escuchar(['epi-anio', 'epi-pais', 'epi-region'], 'input', epidemias);
      epidemias();
    }

    seccionEpidemias();
  };

})(globalThis.MortalidadModulos = globalThis.MortalidadModulos || {});
