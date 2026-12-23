/*
 * El texto de la ficha de cada astro: números con coma decimal y las filas «etiqueta / valor» por categoría.
 * Funciones puras (sin DOM): corren en el navegador (<script>, como AstrosVisor.formatoFicha) y en Node (require).
 */
(function (raiz) {
  'use strict';

  function numeroEs(valor, decimales) {
    const partes = valor.toFixed(decimales).split('.');
    const enteros = partes[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return decimales > 0 ? enteros + ',' + partes[1] : enteros;
  }

  function cientifico(valor) {
    let exp = Math.floor(Math.log10(Math.abs(valor)));
    // 9,996 × 10²² con dos decimales daría «10,00 × 10²²»: es 1,00 × 10²³.
    if (Math.abs(valor / Math.pow(10, exp)).toFixed(2) === '10.00') exp++;
    const sup = { '-': '⁻', '0': '⁰', '1': '¹', '2': '²', '3': '³', '4': '⁴', '5': '⁵', '6': '⁶', '7': '⁷', '8': '⁸', '9': '⁹' };
    return numeroEs(valor / Math.pow(10, exp), 2) + ' × 10' + String(exp).split('').map(c => sup[c]).join('');
  }

  function horas(valor) {
    const abs = Math.abs(valor);
    const texto = abs >= 48 ? numeroEs(abs / 24, 2) + ' d' : numeroEs(abs, abs < 10 ? 2 : 1) + ' h';
    return (valor < 0 ? '−' : '') + texto + (valor < 0 ? ' (retrógrado)' : '');
  }

  function filasFicha(a, astros) {
    const padres = {};
    astros.forEach(x => { padres[x.id] = x.nombre; });
    if (a.categoria === 'sol') {
      return [
        ['Tipo', a.tipo],
        ['Constelación', a.constelacion || '—'],
        ['Signo zodiacal', a.signo || '—'],
        ['Tipo espectral', a.tipo_espectral],
        ['Radio', numeroEs(a.radio_solar, a.radio_solar < 10 ? 2 : a.radio_solar < 100 ? 1 : 0) + ' R☉ (' + numeroEs(a.radio_km, 0) + ' km)'],
        ['Masa', numeroEs(a.masa_solar, a.masa_solar < 10 ? 2 : 1) + ' M☉'],
        ['Temperatura superficial', numeroEs(a.temperatura_superficial_k, 0) + ' K'],
        ['Distancia', a.distancia.unidad === 'UA' ? '1 UA' : numeroEs(a.distancia.valor, Number.isInteger(a.distancia.valor) ? 0 : 1) + ' años luz'],
        ['Edad aproximada', a.edad_aprox_mil_millones_anios == null ? 'Sin dato fiable' : numeroEs(a.edad_aprox_mil_millones_anios, 3) + ' mil millones de años'],
        ['Incertidumbre del radio', a.incertidumbre_radio]
      ];
    }
    const filas = [
      ['Tipo', a.tipo],
      ['Radio medio', numeroEs(a.radio_km, 1) + ' km'],
      ['Masa', cientifico(a.masa_kg) + ' kg'],
      ['Gravedad en la superficie', numeroEs(a.gravedad_ms2, 2) + ' m/s²'],
      ['Densidad media', numeroEs(a.densidad_kg_m3, 0) + ' kg/m³'],
      ['Rotación', horas(a.periodo_rotacion_h)],
      ['Temperatura media', numeroEs(a.temperatura_media_k, 0) + ' K'],
      ['Atmósfera', a.atmosfera]
    ];
    if (a.categoria === 'planeta') {
      filas.splice(6, 0, ['Inclinación del eje', a.inclinacion_eje_grados == null ? 'Desconocida' : numeroEs(a.inclinacion_eje_grados, 2) + '°']);
      filas.push(['Año', numeroEs(a.periodo_orbital_dias, 2) + ' días terrestres']);
      filas.push(['Lunas conocidas', String(a.lunas)]);
      filas.push(['Anillos', a.anillos ? 'Sí' : 'No']);
    } else {
      filas.push(['Cuerpo padre', padres[a.padre]]);
      filas.push(['Distancia al padre', numeroEs(a.distancia_media.valor, 0) + ' km']);
      filas.push(['Órbita', numeroEs(a.periodo_orbital_dias, 3) + ' días']);
    }
    return filas;
  }

  const ETIQUETA_CATEGORIA = { planeta: 'Planeta', luna: 'Luna', sol: 'Estrella' };

  const API = { numeroEs: numeroEs, cientifico: cientifico, horas: horas, filasFicha: filasFicha, ETIQUETA_CATEGORIA: ETIQUETA_CATEGORIA };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    (raiz.AstrosVisor = raiz.AstrosVisor || {}).formatoFicha = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
