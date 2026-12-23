/*
 * El modelo log-cuadrático (Wilmoth et al., 2012): los mismos cálculos que modelo.py, modelo_ajuste.py y modelo_lectura.py,
 * paso por paso. Los coeficientes salen de la tabla `modelo_logcuadratico` (columnas sexo, edad, ax, bx, cx, vx).
 */
(function (M) {
  'use strict';

  var lanzar = M.base.lanzar, comprobarSexo = M.base.comprobarSexo, columnasDe = M.tablas.columnasDe;
  var EDADES_MODELO = [0, 1, 5, 10, 15, 20, 25, 30, 35, 40, 45, 50, 55, 60, 65, 70, 75, 80, 85, 90, 95, 100, 105, 110];
  var EDAD_MAXIMA = EDADES_MODELO[EDADES_MODELO.length - 1];   // 110
  var AMPLITUD = [1, 4].concat(new Array(21).fill(5));

  function crear(tabla) {
    var cache = {};
    function coeficientes(sexo) {
      comprobarSexo(sexo);
      if (cache[sexo]) return cache[sexo];
      var columnas = columnasDe(tabla);
      var filas = tabla.filas.filter(function (fila) { return fila[columnas.sexo] === sexo; });
      var resultado = { ax: [], bx: [], cx: [], vx: [] };
      filas.forEach(function (fila) { ['ax', 'bx', 'cx', 'vx'].forEach(function (k) { resultado[k].push(Number(fila[columnas[k]])); }); });
      if (filas.length !== EDADES_MODELO.length) lanzar('modelo_logcuadratico no tiene los 24 grupos de edad para el sexo ' + sexo);
      return (cache[sexo] = resultado);
    }
    function tablaDeVida(q5, k, sexo) {
      if (!(q5 > 0 && q5 < 1)) lanzar('5q0 fuera de rango: ' + q5);
      var co = coeficientes(sexo), h = Math.log(q5), n = EDADES_MODELO.length;
      var m = co.ax.map(function (a, i) { return Math.exp(a + co.bx[i] * h + co.cx[i] * h * h + co.vx[i] * k); });
      var a0 = m[0] >= 0.107 ? 0.35 : 0.0425 + 2.875 * m[0];
      var q0 = m[0] / (1 + (1 - a0) * m[0]);
      var q = [q0, 1 - (1 - q5) / (1 - q0)], a = [a0, 1.5], i;
      for (i = 2; i < n - 1; i++) { q.push(Math.min(1.0, 5 * m[i] / (1 + 2.5 * m[i]))); a.push(2.5); }
      q.push(1.0);
      a.push(1 / m[n - 1]);
      var l = [1.0];
      for (i = 0; i < n - 1; i++) l.push(l[i] * (1 - q[i]));
      var personasAnio = [];
      for (i = 0; i < n - 1; i++) personasAnio.push(AMPLITUD[i] * l[i + 1] + a[i] * l[i] * q[i]);
      personasAnio.push(l[n - 1] / m[n - 1]);
      var e = new Array(n).fill(0), acumulado = 0;
      for (i = n - 1; i >= 0; i--) { acumulado += personasAnio[i]; e[i] = l[i] > 0 ? acumulado / l[i] : 0; }
      return [l, e];
    }
    function resolverK(q5, e0, sexo) {
      var f = function (k) { return tablaDeVida(q5, k, sexo)[1][0] - e0; };
      var bajo = -10, alto = 10;
      if (!(f(bajo) > 0 && 0 > f(alto))) return null;
      for (var i = 0; i < 50; i++) {
        var medio = (bajo + alto) / 2;
        if (f(medio) > 0) bajo = medio; else alto = medio;
      }
      return (bajo + alto) / 2;
    }
    function perfil(q5PorMil, e0, sexo) {
      var q5 = q5PorMil / 1000;
      if (!(q5 > 0 && q5 < 1)) return null;
      var k = resolverK(q5, e0, sexo);
      return k === null ? null : tablaDeVida(q5, k, sexo);
    }
    return { perfil: perfil, tabla: tablaDeVida, resolverK: resolverK };
  }

  // Proporción de los recién nacidos que llega a `edad` (0 a 110), por interpolación lineal entre los grupos de edad.
  function supervivenciaEn(l, edad) {
    if (!(edad >= 0 && edad <= EDAD_MAXIMA)) lanzar('edad fuera de 0 a ' + EDAD_MAXIMA + ': ' + edad);
    for (var i = 0; i < EDADES_MODELO.length - 1; i++) {
      if (edad <= EDADES_MODELO[i + 1]) {
        var fraccion = (edad - EDADES_MODELO[i]) / (EDADES_MODELO[i + 1] - EDADES_MODELO[i]);
        return l[i] + fraccion * (l[i + 1] - l[i]);
      }
    }
    return l[l.length - 1];
  }

  // La edad a la que la proporción de sobrevivientes baja a `objetivo` (0 < objetivo <= 1); 110 si el modelo no llega.
  function edadDeSupervivencia(l, objetivo) {
    if (!(objetivo > 0 && objetivo <= 1)) lanzar('proporción fuera de (0, 1]: ' + objetivo);
    for (var i = 0; i < EDADES_MODELO.length - 1; i++) {
      if (l[i + 1] <= objetivo && objetivo <= l[i]) {
        if (l[i] === l[i + 1]) return EDADES_MODELO[i];
        return EDADES_MODELO[i] + (l[i] - objetivo) / (l[i] - l[i + 1]) * (EDADES_MODELO[i + 1] - EDADES_MODELO[i]);
      }
    }
    return EDAD_MAXIMA;
  }

  M.modelo = {
    crear: crear, supervivenciaEn: supervivenciaEn, edadDeSupervivencia: edadDeSupervivencia,
    EDADES: EDADES_MODELO, EDAD_MAXIMA: EDAD_MAXIMA,
  };
})(typeof module === 'object' && module.exports ? require('./registro.js') : (globalThis.MortalidadModulos = globalThis.MortalidadModulos || {}));
