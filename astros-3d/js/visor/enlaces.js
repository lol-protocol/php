/*
 * Los enlaces del visor: el astro que pide la dirección (index.html#marte) y el enlace de la ficha a efemerides/,
 * que dice dónde estaba ese astro en una fecha. Funciones puras (sin DOM): corren en el navegador (<script>, como
 * AstrosVisor.enlaces) y en Node (require).
 */
(function (raiz) {
  'use strict';

  const PAGINA_EFEMERIDES = '../efemerides/index.html';
  // Los que calcula efemerides/. La Tierra no está porque las posiciones se ven desde ella.
  const CON_EFEMERIDES = ['sol', 'luna', 'mercurio', 'venus', 'marte', 'jupiter', 'saturno', 'urano', 'neptuno'];

  // El id del astro que nombra el fragmento de la dirección, o null si no hay ninguno con ese id.
  function astroDelFragmento(fragmento, astros) {
    const id = String(fragmento || '').replace(/^#/, '');
    return astros.some(a => a.id === id) ? id : null;
  }

  // El enlace { href, texto } a las posiciones por fecha del astro, o null si efemerides/ no lo calcula.
  function enlaceAEfemerides(a) {
    if (!CON_EFEMERIDES.includes(a.id)) return null;
    return { href: PAGINA_EFEMERIDES, texto: 'Posición por fecha en Efemérides' };
  }

  const API = { CON_EFEMERIDES: CON_EFEMERIDES, astroDelFragmento: astroDelFragmento, enlaceAEfemerides: enlaceAEfemerides };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    (raiz.AstrosVisor = raiz.AstrosVisor || {}).enlaces = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
