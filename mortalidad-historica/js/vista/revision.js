// La sección «Revisión del glosario» de vista.html: marcar términos y copiar las filas para datos/revisiones.csv.
(function (M) {
  'use strict';

  M.vistaRevision = function (ctx) {
    var T = ctx.T, $ = ctx.$, h = ctx.h, limpiar = ctx.limpiar, llenar = ctx.llenar, escuchar = ctx.escuchar,
        vacio = ctx.vacio, tablaDe = ctx.tablaDe, idiomaDe = ctx.idiomaDe, opcionesDeIdioma = ctx.opcionesDeIdioma,
        DELICADAS = ctx.DELICADAS;
    function seccionRevision() {
      var terminos = Mortalidad.objetos(T.causas_historicas);
      var revisiones = Mortalidad.objetos(T.revisiones);
      var modernas = {};
      Mortalidad.objetos(T.causas_modernas).forEach(function (c) { modernas[c.id] = c.nombre_spa; });
      llenar('rev-idioma', opcionesDeIdioma);
      $('rev-fecha').value = new Date().toISOString().slice(0, 10);
      var marcas = {};   // clave -> { resultado, nota }
      function clave(t) { return t.idioma + '|' + t.termino + '|' + t.causa_id; }
      function yaRevisado(t) {
        var huella = Mortalidad.huella(t.termino, t.idioma, t.causa_id, t.confianza);
        return revisiones.some(function (r) {
          return r.idioma === t.idioma && r.termino.toLowerCase() === t.termino.toLowerCase() && r.causa_id === t.causa_id &&
            r.huella === huella && (r.resultado === 'correcto' || r.resultado === 'corregido');
        });
      }
      function campoCsv(v) { return /[",\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; }
      function salidaRevision() {
        var revisor = $('rev-revisor').value.trim(), fecha = $('rev-fecha').value, avisos = [], filas = [];
        terminos.forEach(function (t) {
          var marca = marcas[clave(t)];
          if (!marca || !marca.resultado) return;
          if (marca.resultado !== 'correcto' && !(marca.nota || '').trim()) avisos.push('«' + t.termino + '» (' + marca.resultado + ') necesita una nota.');
          filas.push([t.idioma, t.termino, t.causa_id, Mortalidad.huella(t.termino, t.idioma, t.causa_id, t.confianza), marca.resultado, revisor, fecha, (marca.nota || '').trim()].map(campoCsv).join(','));
        });
        if (filas.length && !revisor) avisos.push('Escribe tu nombre.');
        if (filas.length && !fecha) avisos.push('Elige la fecha.');
        $('rev-avisos').textContent = avisos.length ? avisos.join(' ') : (filas.length ? filas.length + ' filas listas para copiar.' : 'Marca algún término.');
        $('rev-salida').value = filas.join('\n');
      }
      function revision() {
        var idioma = $('rev-idioma').value, ocultar = $('rev-ocultar').checked;
        var tabla = limpiar($('rev-tabla'));
        var delicadas = $('rev-delicadas').checked;
        var lista = terminos.filter(function (t) { return t.idioma === idioma && !(ocultar && yaRevisado(t)) && (delicadas || DELICADAS[t.causa_id] !== 1); });
        var ocultas = terminos.filter(function (t) { return t.idioma === idioma && !delicadas && DELICADAS[t.causa_id] === 1 && !(ocultar && yaRevisado(t)); }).length;
        if (ocultas) tabla.appendChild(h('p', { 'class': 'nota' }, ocultas + ' términos de causas delicadas están ocultos: marca «Mostrar también las causas delicadas» para revisarlos.'));
        var info = idiomaDe(idioma);
        if (!lista.length) { tabla.appendChild(vacio('No hay términos por revisar en este idioma.')); salidaRevision(); return; }
        var cuerpo = h('tbody');
        lista.forEach(function (t) {
          var k = clave(t), nombre = 'r-' + k;
          var radios = [['', '—'], ['correcto', 'correcto'], ['corregir', 'corregir'], ['dudoso', 'dudoso']].map(function (o) {
            var r = h('input', { type: 'radio', name: nombre, value: o[0] });
            if ((marcas[k] ? marcas[k].resultado : '') === o[0]) r.checked = true;
            r.addEventListener('change', function () { marcas[k] = { resultado: o[0], nota: marcas[k] ? marcas[k].nota : '' }; salidaRevision(); });
            return h('label', { style: 'margin-right:.6rem;white-space:nowrap' }, r, ' ' + o[1]);
          });
          var nota = h('input', { type: 'text', 'aria-label': 'Nota sobre ' + t.termino, style: 'width:100%', value: marcas[k] ? marcas[k].nota || '' : '' });
          nota.addEventListener('input', function () { marcas[k] = { resultado: marcas[k] ? marcas[k].resultado : '', nota: nota.value }; salidaRevision(); });
          cuerpo.appendChild(h('tr', {}, h('td', { dir: info[3] ? 'rtl' : 'ltr', lang: idioma }, h('strong', {}, t.termino)), h('td', {}, modernas[t.causa_id] || t.causa_id), h('td', {}, h('span', { 'class': 'etiqueta' }, t.confianza)), h('td', {}, radios), h('td', {}, nota)));
        });
        tabla.appendChild(tablaDe(['Término', 'Causa moderna que se le asigna', 'Confianza', '¿Es correcto?', 'Nota'], cuerpo));
        salidaRevision();
      }
      escuchar(['rev-idioma', 'rev-ocultar', 'rev-delicadas'], 'change', revision);
      escuchar(['rev-revisor', 'rev-fecha'], 'input', salidaRevision);
      $('rev-copiar').addEventListener('click', function () {
        var texto = $('rev-salida').value;
        if (!texto) return;
        if (navigator.clipboard) navigator.clipboard.writeText(texto).catch(function () { $('rev-salida').select(); });
        else { $('rev-salida').select(); document.execCommand('copy'); }
      });
      revision();
    }

    seccionRevision();
  };

})(globalThis.MortalidadModulos = globalThis.MortalidadModulos || {});
