// La sección «Edades de muerte» de vista.html: estadística de población por país y década (nunca de una persona).
(function (M) {
  'use strict';

  M.vistaMuertes = function (ctx) {
    var m = ctx.m, $ = ctx.$, h = ctx.h, limpiar = ctx.limpiar, coma = ctx.coma, llenar = ctx.llenar,
        escuchar = ctx.escuchar, vacio = ctx.vacio, tablaDe = ctx.tablaDe, paises = ctx.paises;
    function seccionMuertes() {
      llenar('mue-pais', [['', '(elige un país)']].concat(paises));
      $('mue-pais').value = 'CL';
      function muertes() {
        var codigo = $('mue-pais').value, anio = parseInt($('mue-anio').value, 10), sexo = $('mue-sexo').value;
        var desde = parseInt($('mue-desde').value, 10);
        var salida = limpiar($('mue-resultado'));
        if (!codigo || isNaN(anio)) { salida.appendChild(vacio('Elige un país y un año.')); return; }
        var comunes = m.edadesDeMuerteComunes(codigo, anio, desde, sexo);
        if (comunes === null) {
          salida.appendChild(vacio('No hay datos para ese país, año y sexo (hay de 1800 a 2009 para ambos sexos, y desde 1950 por sexo, y hace falta la mortalidad infantil del país).'));
          return;
        }
        var decada = Math.floor(anio / 10) * 10;
        var etiqueta = function (n) { return n === 'p50' ? 'la mitad' : n.slice(1) + ' %'; };
        var cuerpo = h('tbody');
        ['p10', 'p25', 'p50', 'p75', 'p90'].forEach(function (n) {
          cuerpo.appendChild(h('tr', {}, h('td', {}, 'Había muerto ' + etiqueta(n) + ' antes de los…'), h('td', { 'class': 'num' }, comunes[n].toFixed(1) + ' años')));
        });
        salida.appendChild(h('p', {}, 'Década ' + decada + '–' + (decada + 9) + ', ' + (desde ? 'de quienes llegaban a los ' + desde + ' años' : 'de todos los nacidos') + ':'));
        salida.appendChild(tablaDe(['Parte de las muertes', ['Edad', 'num']], cuerpo));
        if (desde === 0) {
          var filas = h('tbody');
          [1, 5, 15, 40, 60].forEach(function (e) {
            var p = m.probabilidadDeLlegarA(codigo, anio, e, sexo);
            filas.appendChild(h('tr', {}, h('td', {}, 'Llegaban a ' + (e === 1 ? 'el año' : 'los ' + e + ' años')), h('td', { 'class': 'num' }, (p * 100).toFixed(0) + ' %'), h('td', { 'class': 'num' }, coma(p * 10, 1) + ' de cada 10 nacidos')));
          });
          salida.appendChild(tablaDe(['Supervivencia', ['Proporción', 'num'], ['De 10 niños', 'num']], filas));
        }
      }
      escuchar(['mue-pais', 'mue-anio', 'mue-sexo', 'mue-desde'], 'input', muertes);
      muertes();
    }

    seccionMuertes();
  };

})(globalThis.MortalidadModulos = globalThis.MortalidadModulos || {});
