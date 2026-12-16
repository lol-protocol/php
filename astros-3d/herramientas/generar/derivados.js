'use strict';

// Valores que salen de otros (gravedad, densidad; radio y masa del Sol) y no se guardan en datos/estatico/astros.json.

const G = 6.674e-11;          // constante de gravitación, m³ kg⁻¹ s⁻²
const RADIO_SOL_KM = 695700;
const MASA_SOL_KG = 1.989e30;

function ajustarDerivados(astro) {
  const derivado = Object.assign({}, astro);
  if (astro.categoria === 'sol') {
    derivado.radio_km = Math.round(astro.radio_solar * RADIO_SOL_KM);
    derivado.masa_kg = astro.masa_solar * MASA_SOL_KG;
    derivado.gravedad_ms2 = null;
    derivado.densidad_kg_m3 = null;
    return derivado;
  }
  const radioM = astro.radio_km * 1000;
  derivado.gravedad_ms2 = (G * astro.masa_kg) / (radioM * radioM);
  derivado.densidad_kg_m3 = astro.masa_kg / ((4 / 3) * Math.PI * radioM * radioM * radioM);
  return derivado;
}

module.exports = { ajustarDerivados };
