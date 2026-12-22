// El gráfico de líneas de vista.html (SVG a mano): los ejes, las series y la leyenda.
(function (M) {
  'use strict';

  M.vistaGrafico = {
    // El gráfico de líneas en SVG y su leyenda; `dom` son los ayudantes de dom.js.
    crear: function (dom) {
      var h = dom.h, s = dom.s, miles = dom.miles;
      // series: [{nombre, color, trazo, puntos: [[x, y], ...]}]
      function grafico(series, xmin, xmax, ymax) {
        var W = 640, H = 300, ml = 40, mr = 12, mt = 12, mb = 28;
        var svg = s('svg', { viewBox: '0 0 ' + W + ' ' + H, focusable: 'false' });
        var X = function (x) { return ml + (x - xmin) / (xmax - xmin) * (W - ml - mr); };
        var Y = function (y) { return H - mb - y / ymax * (H - mt - mb); };
        for (var i = 0; i <= 4; i++) {
          var v = ymax * i / 4;
          svg.appendChild(s('line', { 'class': 'eje', x1: ml, x2: W - mr, y1: Y(v), y2: Y(v) }));
          svg.appendChild(s('text', { x: ml - 4, y: Y(v) + 4, 'text-anchor': 'end' }, miles(v)));
        }
        var paso = (xmax - xmin) > 150 ? 50 : 25;
        for (var x = Math.ceil(xmin / paso) * paso; x <= xmax; x += paso) {
          svg.appendChild(s('text', { x: X(x), y: H - 8, 'text-anchor': 'middle' }, String(x)));
        }
        series.forEach(function (serie) {
          if (serie.banda && serie.banda.length > 1) {
            var arriba = serie.banda.map(function (p) { return X(p[0]).toFixed(1) + ',' + Y(Math.min(p[2], ymax)).toFixed(1); });
            var abajo = serie.banda.slice().reverse().map(function (p) { return X(p[0]).toFixed(1) + ',' + Y(Math.max(p[1], 0)).toFixed(1); });
            svg.appendChild(s('polygon', { points: arriba.concat(abajo).join(' '), style: 'fill:' + serie.color + ';fill-opacity:.18;stroke:none' }));
          }
          var trozos = [], actual = [];
          serie.puntos.forEach(function (p) { if (p === null) { if (actual.length) trozos.push(actual); actual = []; } else actual.push(X(p[0]).toFixed(1) + ',' + Y(p[1]).toFixed(1)); });
          if (actual.length) trozos.push(actual);
          trozos.forEach(function (t) { svg.appendChild(s('polyline', { points: t.join(' '), fill: 'none', style: 'stroke:' + serie.color, 'stroke-width': 2, 'stroke-dasharray': serie.trazo || 'none' })); });
        });
        return svg;
      }

      function leyenda(series) {
        var ul = h('ul', { 'class': 'leyenda' });
        series.forEach(function (serie) {
          var muestra = s('svg', { viewBox: '0 0 32 10', width: 32, height: 10, 'aria-hidden': 'true', style: 'width:2rem;height:.65rem;flex:none' });
          muestra.appendChild(s('line', { x1: 1, x2: 31, y1: 5, y2: 5, 'stroke-width': 2, 'stroke-dasharray': serie.trazo || 'none', style: 'stroke:' + serie.color }));
          ul.appendChild(h('li', {}, muestra, serie.nombre));
        });
        return ul;
      }
      return { grafico: grafico, leyenda: leyenda };
    },
  };

})(globalThis.MortalidadModulos = globalThis.MortalidadModulos || {});
