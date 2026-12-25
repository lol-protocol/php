'use strict';

// De la etiqueta de Wikidata al nombre que muestra el visor. Las reglas valen para cualquier astro; lo que no sale
// de una regla está en CORRECCIONES, uno por uno.

const LATINOS = ['en', 'pt', 'fr', 'it', 'de', 'nl', 'sv', 'pl', 'tr', 'vi', 'id', 'ro', 'cs', 'fi', 'sw', 'da'];
// Lo que la etiqueta añade al nombre: «planeta», «estrella», «sistema».
const SUFIJOS = { en: [' system'], hi: [' तारा तंत्र', ' तारा', ' ग्रह'], bn: [' তারা ব্যবস্থা', ' নক্ষত্র', ' গ্রহ'] };
// Las etiquetas «zh» mezclan chino tradicional y simplificado; el resto del repositorio usa el simplificado.
const SIMPLIFICADO = { 衛: '卫', 穀: '谷', 織: '织', 參: '参', 畢: '毕', 軒: '轩', 轅: '辕', 車: '车', 陽: '阳' };
const DE_BAYER = /^(alpha|alfa|beta) /i;

const CORRECCIONES = {
  ar: { luna: 'القمر', vega: 'النسر الواقع' },   // «luna» en general, y sin traducir
  de: { triton: 'Triton' },                      // «Neptun I Triton»
  el: { deneb: 'Ντενέμπ' },                      // tenía el nombre de Arturo
  id: { mercurio: 'Merkurius' },                 // en inglés
  tr: { venus: 'Venüs' }                         // un nombre popular («estrella del pastor»)
};

// El nombre, o null si no hay: en los idiomas de alfabeto latino vale entonces el nombre internacional (el inglés).
function limpiar(id, idioma, etiqueta, internacional) {
  const corregido = CORRECCIONES[idioma] && CORRECCIONES[idioma][id];
  if (corregido) return corregido;
  const latino = LATINOS.includes(idioma);
  if (!etiqueta) return latino ? internacional : null;
  let nombre = etiqueta.replace(/\s*\([^)]*\)/g, '').trim();
  if (latino && DE_BAYER.test(nombre)) return internacional;
  const sufijo = (SUFIJOS[idioma] || []).find(s => nombre.endsWith(s));
  if (sufijo) nombre = nombre.slice(0, -sufijo.length);
  if (idioma === 'zh') nombre = [...nombre].map(c => SIMPLIFICADO[c] || c).join('');
  // toLocaleUpperCase('el') quitaría la tilde: solo el turco necesita la suya (i → İ).
  return (idioma === 'tr' ? nombre.charAt(0).toLocaleUpperCase('tr') : nombre.charAt(0).toUpperCase()) + nombre.slice(1);
}

module.exports = { limpiar, CORRECCIONES };
