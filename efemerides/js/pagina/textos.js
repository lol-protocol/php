/* Los nombres que muestra la página: meses, signos (con su símbolo), astros, fases de la Luna, movimientos, estaciones y ángulos. */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica();
  } else {
    raiz.EfemeridesPaginaModulos = raiz.EfemeridesPaginaModulos || {};
    raiz.EfemeridesPaginaModulos.textos = fabrica();
  }
}(typeof self !== 'undefined' ? self : this, function () {
  'use strict';

  return {
    MESES: ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'],
    SIGNOS: {
      aries: '♈ Aries', tauro: '♉ Tauro', geminis: '♊ Géminis', cancer: '♋ Cáncer', leo: '♌ Leo', virgo: '♍ Virgo',
      libra: '♎ Libra', escorpio: '♏ Escorpio', sagitario: '♐ Sagitario', capricornio: '♑ Capricornio', acuario: '♒ Acuario', piscis: '♓ Piscis'
    },
    ASTROS: {
      sol: 'Sol', luna: 'Luna', mercurio: 'Mercurio', venus: 'Venus', marte: 'Marte', jupiter: 'Júpiter',
      saturno: 'Saturno', urano: 'Urano', neptuno: 'Neptuno'
    },
    FASES: {
      nueva: 'luna nueva', creciente: 'creciente', cuarto_creciente: 'cuarto creciente', gibosa_creciente: 'gibosa creciente',
      llena: 'luna llena', gibosa_menguante: 'gibosa menguante', cuarto_menguante: 'cuarto menguante', menguante: 'menguante'
    },
    MOVIMIENTOS: { directo: '', retrogrado: 'retrógrado', estacionario: 'casi detenido' },
    ESTACIONES: {
      equinoccio_marzo: 'Equinoccio de marzo', solsticio_junio: 'Solsticio de junio',
      equinoccio_septiembre: 'Equinoccio de septiembre', solsticio_diciembre: 'Solsticio de diciembre'
    },
    ECLIPSES: {
      sol: { total: 'total', anular: 'anular', hibrido: 'híbrido (total y anular)', parcial: 'parcial' },
      luna: { total: 'total', parcial: 'parcial', penumbral: 'penumbral' }
    },
    ANGULOS: {
      conjuncion: 'conjunción (0°)', sextil: 'sextil (60°)', cuadratura: 'cuadratura (90°)', trigono: 'trígono (120°)', oposicion: 'oposición (180°)'
    }
  };
}));
