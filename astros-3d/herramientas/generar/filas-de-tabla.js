'use strict';

// Una fila de la tabla de características por cada categoría de astro.

const { numero, cientifico, horas, radioSolar, masaSolar, distanciaDeEstrella } = require('../../js/nucleo/formato.js');

function filaPlaneta(a) {
  return `| ${a.nombre} | ${a.tipo} | ${numero(a.radio_km, 1)} | ${cientifico(a.masa_kg)} | ${numero(a.densidad_kg_m3, 0)} | ${numero(a.gravedad_ms2, 2)} | ${horas(a.periodo_rotacion_h)} | ${a.inclinacion_eje_grados == null ? '—' : numero(a.inclinacion_eje_grados, 2)} | ${numero(a.periodo_orbital_dias, 2)} | ${numero(a.temperatura_media_k, 0)} | ${a.lunas} | ${a.anillos ? 'Sí' : 'No'} | ${a.atmosfera} |`;
}

function filaLuna(a, padres) {
  return `| ${a.nombre} | ${padres[a.padre]} | ${numero(a.radio_km, 1)} | ${cientifico(a.masa_kg)} | ${numero(a.gravedad_ms2, 3)} | ${horas(a.periodo_rotacion_h)} | ${numero(a.periodo_orbital_dias, a.periodo_orbital_dias < 1 ? 3 : 2)} | ${numero(a.distancia_media.valor, 0)} | ${numero(a.temperatura_media_k, 0)} | ${a.atmosfera} |`;
}

function filaSol(a) {
  const edad = a.edad_aprox_mil_millones_anios == null ? '—' : numero(a.edad_aprox_mil_millones_anios, 3);
  return `| ${a.nombre} | ${a.constelacion || '—'} | ${a.signo || '—'} | ${a.tipo_espectral} | ${radioSolar(a.radio_solar)} | ${numero(a.radio_km, 0)} | ${masaSolar(a.masa_solar)} | ${numero(a.temperatura_superficial_k, 0)} | ${distanciaDeEstrella(a.distancia)} | ${edad} | ${a.incertidumbre_radio} |`;
}

module.exports = { filaPlaneta, filaLuna, filaSol };
