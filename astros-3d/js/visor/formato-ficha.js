/*
 * El texto de la ficha de cada astro: las filas «etiqueta / valor» por categoría (los números, con js/nucleo/formato.js).
 * Funciones puras (sin DOM): corren en el navegador (<script>, como AstrosVisor.formatoFicha) y en Node (require).
 */
(function (raiz) {
  'use strict';

  const FORMATO = typeof module !== 'undefined' && module.exports ? require('../nucleo/formato.js') : raiz.AstrosFormato;
  const { numero, cientifico, radioSolar, masaSolar, distanciaDeEstrella } = FORMATO;

  // En la ficha, además del signo, se dice con palabras que el giro es retrógrado.
  function rotacion(valor) {
    return FORMATO.horas(valor) + (valor < 0 ? ' (retrógrado)' : '');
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
        ['Radio', radioSolar(a.radio_solar) + ' R☉ (' + numero(a.radio_km, 0) + ' km)'],
        ['Masa', masaSolar(a.masa_solar) + ' M☉'],
        ['Temperatura superficial', numero(a.temperatura_superficial_k, 0) + ' K'],
        ['Distancia', distanciaDeEstrella(a.distancia)],
        ['Edad aproximada', a.edad_aprox_mil_millones_anios == null ? 'Sin dato fiable' : numero(a.edad_aprox_mil_millones_anios, 3) + ' mil millones de años'],
        ['Incertidumbre del radio', a.incertidumbre_radio]
      ];
    }
    const filas = [
      ['Tipo', a.tipo],
      ['Radio medio', numero(a.radio_km, 1) + ' km'],
      ['Masa', cientifico(a.masa_kg) + ' kg'],
      ['Gravedad en la superficie', numero(a.gravedad_ms2, 2) + ' m/s²'],
      ['Densidad media', numero(a.densidad_kg_m3, 0) + ' kg/m³'],
      ['Rotación', rotacion(a.periodo_rotacion_h)],
      ['Temperatura media', numero(a.temperatura_media_k, 0) + ' K'],
      ['Atmósfera', a.atmosfera]
    ];
    if (a.categoria === 'planeta') {
      filas.splice(6, 0, ['Inclinación del eje', a.inclinacion_eje_grados == null ? 'Desconocida' : numero(a.inclinacion_eje_grados, 2) + '°']);
      filas.push(['Año', numero(a.periodo_orbital_dias, 2) + ' días terrestres']);
      filas.push(['Lunas conocidas', String(a.lunas)]);
      filas.push(['Anillos', a.anillos ? 'Sí' : 'No']);
    } else {
      filas.push(['Cuerpo padre', padres[a.padre]]);
      filas.push(['Distancia al padre', numero(a.distancia_media.valor, 0) + ' km']);
      filas.push(['Órbita', numero(a.periodo_orbital_dias, 3) + ' días']);
    }
    return filas;
  }

  const ETIQUETA_CATEGORIA = { planeta: 'Planeta', luna: 'Luna', sol: 'Estrella' };

  const API = { filasFicha: filasFicha, ETIQUETA_CATEGORIA: ETIQUETA_CATEGORIA };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    (raiz.AstrosVisor = raiz.AstrosVisor || {}).formatoFicha = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
