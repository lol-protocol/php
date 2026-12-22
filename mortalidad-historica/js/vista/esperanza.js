// La sección «Esperanza de vida» de vista.html: esperanza restante, su banda y la supervivencia por país y década.
(function (M) {
  'use strict';

  M.vistaEsperanza = function (ctx) {
    var m = ctx.m, T = ctx.T, $ = ctx.$, h = ctx.h, limpiar = ctx.limpiar, llenar = ctx.llenar,
        escuchar = ctx.escuchar, vacio = ctx.vacio, tablaDe = ctx.tablaDe, paises = ctx.paises, grafico = ctx.grafico,
        leyenda = ctx.leyenda;
    function seccionEsperanza() {
      llenar('esp-pais', [['', '(elige un país)']].concat(paises));
      var regionesRiley = h('optgroup', { label: 'Regiones (solo el valor previo a la transición, 1770)' });
      llenar(regionesRiley, Mortalidad.REGIONES.map(function (r) { return ['R:' + r, r]; }));
      $('esp-pais').appendChild(regionesRiley);
      $('esp-pais').value = 'SE';
      function esperanza() {
        var codigo = $('esp-pais').value, sexo = $('esp-sexo').value, bandas = $('esp-bandas').checked;
        var tabla = limpiar($('esp-tabla')), graf = limpiar($('esp-grafico'));
        if (!codigo) return;
        var EDADES = [5, 15, 30, 45, 60];
        var filas = [], nacer = [], banda0 = [], porEdad = {};
        EDADES.forEach(function (x) { porEdad[x] = []; });
        for (var d = 1500; d <= 2000; d += 10) {
          var e0 = m.esperanzaRestante(codigo, d, 0, sexo);
          if (e0 === null) continue;
          var b0 = m.bandaEsperanza(codigo, d, 0, sexo);
          nacer.push([d + 5, e0]);
          if (b0) banda0.push([d + 5, b0[0], b0[1]]);
          var fila = { decada: d, e0: e0, b0: b0, e: {}, b: {}, l5: sexo === 'T' ? m.supervivencia(codigo, d, 5, 'T') : null };
          EDADES.forEach(function (x) {
            var e = m.esperanzaRestante(codigo, d, x, sexo);
            fila.e[x] = e;
            fila.b[x] = e === null ? null : m.bandaEsperanza(codigo, d, x, sexo);
            porEdad[x].push(e === null ? null : [d + 5, x + e]);
          });
          filas.push(fila);
        }
        if (!filas.length) { tabla.appendChild(vacio('No hay datos de este país' + (sexo === 'T' ? '.' : ' para ese sexo (hay desde 1950).'))); return; }
        var xmin = Math.floor(filas[0].decada / 50) * 50;
        var series = [{ nombre: 'Al nacer', color: 'var(--linea1)', puntos: nacer, banda: bandas ? banda0 : null }];
        var estilos = [['var(--linea2)', '5 4'], ['var(--linea3)', '2 3'], ['var(--linea4)', '8 3 2 3'], ['var(--linea5)', '1 4']];
        [[5, 0], [15, 1], [45, 2], [60, 3]].forEach(function (p) {
          if (porEdad[p[0]].some(function (v) { return v !== null; })) {
            series.push({ nombre: 'Edad media de muerte de quien cumplía ' + p[0], color: estilos[p[1]][0], trazo: estilos[p[1]][1], puntos: porEdad[p[0]] });
          }
        });
        graf.appendChild(grafico(series, xmin, 2010, 100));
        graf.appendChild(leyenda(series));
        var cuerpo = h('tbody');
        var num = function (v, b) {
          var texto = v === null ? '' : v.toFixed(1) + (bandas && b ? ' (' + b[0].toFixed(1) + '–' + b[1].toFixed(1) + ')' : '');
          return h('td', { 'class': 'num' }, texto);
        };
        filas.forEach(function (f) {
          var calidad = f.decada < 1950 ? 'estimación (C)' : (sexo === 'T' ? 'ONU (B); desde los 15, modelo (C)' : 'ONU (B); desde los 5, modelo (C)');
          cuerpo.appendChild(h('tr', {}, h('td', {}, f.decada + '–' + (f.decada + 9)), num(f.e0, f.b0), num(f.e[5], f.b[5]), num(f.e[15], f.b[15]), num(f.e[30], f.b[30]), num(f.e[45], f.b[45]), num(f.e[60], f.b[60]),
            h('td', { 'class': 'num' }, f.l5 === null ? '' : Math.round(f.l5 * 100) + ' %'), h('td', {}, calidad)));
        });
        tabla.appendChild(tablaDe(['Década', ['Al nacer', 'num'], ['Restante a los 5', 'num'], ['a los 15', 'num'], ['a los 30', 'num'], ['a los 45', 'num'], ['a los 60', 'num'], ['Llega a los 5', 'num'], 'Calidad'],
          cuerpo, {}, 'Esperanza de vida restante por década y edad'));
      }
      escuchar(['esp-pais', 'esp-sexo', 'esp-bandas'], 'change', esperanza);
      esperanza();
    }

    seccionEsperanza();
  };

})(globalThis.MortalidadModulos = globalThis.MortalidadModulos || {});
