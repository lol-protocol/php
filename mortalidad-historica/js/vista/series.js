// Las secciones «Londres» e «Inglaterra» de vista.html: las muertes por año y las tasas de natalidad y mortalidad.
(function (M) {
  'use strict';

  M.vistaSeries = function (ctx) {
    var m = ctx.m, $ = ctx.$, h = ctx.h, limpiar = ctx.limpiar, miles = ctx.miles, coma = ctx.coma, vacio = ctx.vacio,
        grafico = ctx.grafico;
    function seccionLondres() {
      var londres = [];
      for (var a = 1629; a <= 1902; a++) { var mm = m.muertesLondres(a); londres.push(mm === null ? null : [a, mm.totales]); }
      $('lon-grafico').appendChild(grafico([{ nombre: 'Muertes por año (todas las causas)', color: 'var(--linea1)', puntos: londres }], 1629, 1902, 100000));
      function londresAnio() {
        var anio = parseInt($('lon-anio').value, 10);
        var salida = limpiar($('lon-resultado'));
        var r = isNaN(anio) ? null : m.muertesLondres(anio);
        if (!r) { salida.appendChild(vacio('No hay dato de ese año (la serie va de 1629 a 1902 y tiene huecos).')); return; }
        var x = m.excesoDeMuertesLondres(anio);
        salida.appendChild(h('p', {}, h('strong', {}, miles(r.totales)), ' muertes en total, ', h('strong', {}, miles(r.viruela)), ' por viruela' + (x === null ? '.' : '; ' + coma(x, 2) + ' veces las de los años vecinos.')));
      }
      $('lon-anio').addEventListener('input', londresAnio);
      londresAnio();
    }

    function seccionInglaterra() {
      var inglaterra = [];
      for (var ai = 1541; ai <= 2015; ai++) { var ti = m.tasasInglaterra(ai); if (ti !== null) inglaterra.push([ai, ti.mortalidad]); }
      $('ing-grafico').appendChild(grafico([{ nombre: 'Muertes por mil habitantes', color: 'var(--linea1)', puntos: inglaterra }], 1541, 2015, 40));
      function inglaterraAnio() {
        var anio = parseInt($('ing-anio').value, 10);
        var salida = limpiar($('ing-resultado'));
        var t = isNaN(anio) ? null : m.tasasInglaterra(anio);
        if (!t) { salida.appendChild(vacio('Ese año no tiene punto (hasta 1861 solo hay uno cada cinco años: 1541, 1546, 1551…; la serie termina en 2015).')); return; }
        var x = m.excesoDeMortalidadInglaterra(anio);
        salida.appendChild(h('p', {}, h('strong', {}, coma(t.mortalidad, 1)), ' muertes por mil habitantes y ', h('strong', {}, coma(t.natalidad, 1)), ' nacimientos por mil' + (x === null ? '.' : '; ' + coma(x, 2) + ' veces la mortalidad de los puntos vecinos.')));
      }
      function inglaterraAnormales() {
        var umbral = parseFloat($('ing-umbral').value);
        var salida = limpiar($('ing-anormales'));
        if (isNaN(umbral)) return;
        var r = m.aniosDeMortalidadAnormalInglaterra(umbral);
        if (!r.length) { salida.appendChild(vacio('Ningún punto llega a ese exceso.')); return; }
        salida.appendChild(h('p', {}, 'Puntos con mortalidad anormal: ' + r.map(function (e) { return e.anio + ' (' + coma(e.exceso, 2) + ' ×)'; }).join(', ') + '.'));
      }
      $('ing-anio').addEventListener('input', inglaterraAnio);
      $('ing-umbral').addEventListener('input', inglaterraAnormales);
      inglaterraAnio();
      inglaterraAnormales();
    }

    seccionLondres();
    seccionInglaterra();
  };

})(globalThis.MortalidadModulos = globalThis.MortalidadModulos || {});
