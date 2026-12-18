// La página vista.html: cada sección lee de Mortalidad (js/mortalidad.js) y pinta con el DOM, sin dependencias.
// vista_html.py incrusta este archivo en vista_plantilla.html y llama a iniciarVista con las tablas y los idiomas.
// Como va dentro de un <script>, no puede llevar la etiqueta que lo cierra ni las marcas de la plantilla.
function iniciarVista(T, IDIOMAS) {
  'use strict';
  var m = Mortalidad.crear(T);
  var $ = function (id) { return document.getElementById(id); };
  var NS = 'http://www.w3.org/2000/svg';
  // Causas que se muestran detrás de un aviso (los datos y las consultas no cambian; es solo la vista). Ver PRIVACIDAD.md, §3.7.
  var DELICADAS = { suicidio: 1, locura: 1, sifilis: 1, lepra: 1, muerte_de_parto: 1, fiebre_puerperal: 1 };
  var paises = T.paises.filas.map(function (f) { return [f[0], f[1]]; }).sort(function (a, b) { return a[1].localeCompare(b[1], 'es'); });
  var opcionesDeIdioma = IDIOMAS.map(function (i) { return [i[0], i[1] + ' (' + i[2] + ')']; });

  // ---- Ayudantes del DOM
  function conAtributos(e, atributos) {
    Object.keys(atributos || {}).forEach(function (k) { e.setAttribute(k, atributos[k]); });
    return e;
  }
  function h(tag, atributos) {
    var e = conAtributos(document.createElement(tag), atributos);
    var agregar = function (c) {
      if (Array.isArray(c)) c.forEach(agregar);
      else if (c !== null && c !== undefined && c !== false) e.appendChild(typeof c === 'object' ? c : document.createTextNode(String(c)));
    };
    for (var i = 2; i < arguments.length; i++) agregar(arguments[i]);
    return e;
  }
  function s(tag, atributos, texto) {
    var e = conAtributos(document.createElementNS(NS, tag), atributos);
    if (texto !== undefined) e.textContent = texto;
    return e;
  }
  function limpiar(e) { while (e.firstChild) e.removeChild(e.firstChild); return e; }
  function miles(n) { return String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, '\u00a0'); }
  function coma(n, decimales) { return n.toFixed(decimales).replace('.', ','); }
  function opcion(valor, texto) { return h('option', { value: valor }, texto); }
  // Agrega las opciones [valor, texto] a un <select> (por su id) o a un <optgroup>.
  function llenar(destino, opciones) {
    var e = typeof destino === 'string' ? $(destino) : destino;
    opciones.forEach(function (o) { e.appendChild(opcion(o[0], o[1])); });
  }
  function escuchar(ids, evento, funcion) { ids.forEach(function (id) { $(id).addEventListener(evento, funcion); }); }
  function vacio(texto, extra) { return h('p', Object.assign({ 'class': 'vacio' }, extra), texto); }
  // Una tabla con su cabecera: cada cabecera es un texto o [texto, clase]; `titulo` es un <caption> solo para lectores de pantalla.
  function tablaDe(cabeceras, cuerpo, atributos, titulo) {
    var ths = cabeceras.map(function (c) { return Array.isArray(c) ? h('th', { 'class': c[1] }, c[0]) : h('th', {}, c); });
    return h('table', atributos, titulo ? h('caption', { 'class': 'sr' }, titulo) : null, h('thead', {}, h('tr', {}, ths)), cuerpo);
  }
  function idiomaDe(codigo) { return IDIOMAS.filter(function (i) { return i[0] === codigo; })[0]; }

  // ---- Gráficos (SVG a mano)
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

  // ---- Secciones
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

  // ---- Causas de defunción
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
      if (reveladoPara !== clave && r.some(function (x) { return DELICADAS[x.causa_id] === 1; })) {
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
    $('causa-termino').addEventListener('input', causas);
    $('causa-idioma').addEventListener('change', causas);
    causas();
  }

  // ---- Epidemias
  function seccionEpidemias() {
    llenar('epi-pais', [['', '(todos)']].concat(paises));
    llenar('epi-region', [['', '(todas)']].concat(Mortalidad.REGIONES.map(function (r) { return [r, r]; })));
    function epidemias() {
      var anio = parseInt($('epi-anio').value, 10);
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

  // ---- Esperanza de vida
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

  // ---- Edades de muerte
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

  // ---- Londres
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

  // ---- Inglaterra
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

  // ---- Revisión del glosario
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

  navegacion();
  seccionCausas();
  seccionEpidemias();
  seccionEsperanza();
  seccionMuertes();
  seccionLondres();
  seccionInglaterra();
  seccionRevision();
  var inicial = location.hash.slice(1);
  if (secciones.indexOf(inicial) >= 0) mostrar(inicial);
}
