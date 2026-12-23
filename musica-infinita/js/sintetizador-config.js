/*
 * Sintetizador: configuración de cada canal del generador y ajustes del nivelador de sonoridad.
 *
 * Solo navegador. Se carga antes de sintetizador.js.
 */
(function (raiz) {
  'use strict';

  const { CANAL_BATERIA } = raiz.Utilidades;

  // Configuración de cada canal (por voz del generador).
  const CANALES = {
    0: { vol: 0.8, pan: 0, rev: 0.3, eco: 0.14 }, // melodía
    1: { vol: 0.4, pan: -0.22, rev: 0.42, eco: 0 }, // acordes
    2: { vol: 0.72, pan: 0, rev: 0.08, eco: 0 }, // bajo
    3: { vol: 0.36, pan: 0.28, rev: 0.36, eco: 0.16 }, // arpegio
    4: { vol: 0.42, pan: 0.18, rev: 0.34, eco: 0.1 }, // contramelodía
    [CANAL_BATERIA]: { vol: 0.62, pan: 0, rev: 0.1, eco: 0 }, // batería
  };
  // Ajustes del nivelador de sonoridad (ver el constructor del motor).
  const NIVELADOR = { umbral: -42, rodilla: 24, razon: 8, ataque: 0.25, liberacion: 2, compensacionDb: -3 };

  const CANAL_GENERICO = { vol: 0.55, pan: 0, rev: 0.22, eco: 0 };

  raiz.SintetizadorConfig = { CANALES: CANALES, NIVELADOR: NIVELADOR, CANAL_GENERICO: CANAL_GENERICO };
})(typeof globalThis !== 'undefined' ? globalThis : this);
