/*
 * Los nombres de los astros en 30 idiomas (datos/estatico/nombres.json, de Wikidata). El español es el de astros.json.
 * Funciones puras (sin DOM): corren en el navegador (AstrosNombres) y en Node (require).
 */
(function (raiz) {
  'use strict';

  const IDIOMA_POR_DEFECTO = 'es';
  const IDIOMA_DE_RESPALDO = 'en';   // para los nombres que un idioma no tiene

  // El idioma guardado, si es uno de los que hay; si no, el español.
  function idiomaValido(idioma, datos) {
    return Object.prototype.hasOwnProperty.call(datos.idiomas, String(idioma)) ? idioma : IDIOMA_POR_DEFECTO;
  }

  // El nombre del astro en ese idioma: { texto, lang }. `lang` dice en qué idioma está de verdad (el de respaldo, si falta).
  function nombreEn(astro, idioma, datos) {
    if (idioma === IDIOMA_POR_DEFECTO) return { texto: astro.nombre, lang: IDIOMA_POR_DEFECTO };
    const nombres = datos.nombres[astro.id];
    const lang = nombres[idioma] ? idioma : IDIOMA_DE_RESPALDO;
    return { texto: nombres[lang], lang: lang };
  }

  const API = { IDIOMA_POR_DEFECTO: IDIOMA_POR_DEFECTO, idiomaValido: idiomaValido, nombreEn: nombreEn };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    raiz.AstrosNombres = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
