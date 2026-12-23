// La sección «Causas de defunción» de vista.html: el glosario por idioma, con las causas delicadas detrás de un aviso.
(function (M) {
  'use strict';

  M.vistaCausas = function (ctx) {
    var m = ctx.m, $ = ctx.$, h = ctx.h, limpiar = ctx.limpiar, llenar = ctx.llenar, vacio = ctx.vacio,
        tablaDe = ctx.tablaDe, idiomaDe = ctx.idiomaDe, opcionesDeIdioma = ctx.opcionesDeIdioma,
        esDelicada = ctx.esDelicada, escuchar = ctx.escuchar, activar = ctx.activar;
    // Las series de 4 o más códigos consecutivos («X60, …, X84») se acortan a «X60–X84»; igual que cie10_compacto de textos.py.
    function cie10Compacto(codigos) {
      var salida = [], i = 0;
      while (i < codigos.length) {
        var j = i;
        while (j + 1 < codigos.length && codigos[j].indexOf('.') < 0 && codigos[j + 1].indexOf('.') < 0 &&
               codigos[j + 1].charAt(0) === codigos[j].charAt(0) && parseInt(codigos[j + 1].slice(1), 10) === parseInt(codigos[j].slice(1), 10) + 1) j++;
        if (j - i + 1 >= 4) salida.push(codigos[i] + '–' + codigos[j]);
        else for (var k = i; k <= j; k++) salida.push(codigos[k]);
        i = j + 1;
      }
      return salida.join(', ');
    }
    function seccionCausas() {
      var reveladoPara = '';
      llenar('causa-idioma', opcionesDeIdioma);
      function causas() {
        var termino = $('causa-termino').value.trim();
        var idioma = $('causa-idioma').value;
        var salida = limpiar($('causa-resultado'));
        salida.dir = idiomaDe(idioma)[3] ? 'rtl' : 'ltr';
        if (!termino) { salida.appendChild(vacio('Escribe un término tal como aparece en el registro.')); return; }
        var r = m.causaModerna(termino, idioma);
        if (!r.length) {
          salida.appendChild(vacio('No está en el glosario de ese idioma (eso no quiere decir que no exista: el glosario es un borrador pequeño).', { dir: 'ltr' }));
          return;
        }
        var clave = idioma + '|' + termino;
        if (reveladoPara !== clave && r.some(function (x) { return esDelicada(x.causa_id); })) {
          var boton = h('button', { type: 'button', id: 'causa-mostrar' }, 'Mostrar de todos modos');
          boton.addEventListener('click', function () { reveladoPara = clave; causas(); });
          salida.appendChild(h('div', { 'class': 'aviso', role: 'note', dir: 'ltr' },
            h('p', {}, h('strong', {}, 'Este término puede referirse a una causa delicada'), ' (suicidio, enfermedad mental, sífilis, lepra o muerte en el parto). Es vocabulario de los registros antiguos, no un diagnóstico, y no dice nada de ninguna persona: aparece en el glosario porque los registros lo usaban.'),
            boton));
          return;
        }
        var cuerpo = h('tbody');
        r.forEach(function (x) {
          cuerpo.appendChild(h('tr', {}, h('td', {}, x.nombre), h('td', {}, cie10Compacto(x.cie10)), h('td', {}, h('span', { 'class': 'etiqueta' }, x.confianza)), h('td', {}, x.nota)));
        });
        salida.appendChild(tablaDe(['Causa moderna posible', 'CIE-10', 'Confianza', 'Nota'], cuerpo, { dir: 'ltr' }));
      }
      escuchar(['causa-termino'], 'input', causas);
      activar(['causa-idioma'], 'change', causas);
    }

    seccionCausas();
  };

})(globalThis.MortalidadModulos = globalThis.MortalidadModulos || {});
