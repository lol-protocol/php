/*
 * Dibuja un astro en un buffer RGBA: recorre la textura píxel a píxel y pide el color a js/texturas/tipos.js según el tipo
 * de textura del astro. Función pura (sin DOM ni WebGL): corre en el navegador (<script>) y en Node (require).
 */
(function (raiz) {
  'use strict';

  const esNode = typeof module !== 'undefined' && module.exports;
  const RUIDO = esNode ? require('./ruido.js') : raiz.AstrosTexturasRuido;
  const { clamp, crearRng, semillaDe, recorrerPixeles } = RUIDO;
  const COLOR = esNode ? require('./color.js') : raiz.AstrosTexturasColor;
  const { hexARgb } = COLOR;
  const FORMAS = esNode ? require('./formas.js') : raiz.AstrosTexturasFormas;
  const { mapaCrateres, estamparVolcanes } = FORMAS;
  const TIPOS = esNode ? require('./tipos.js') : raiz.AstrosTexturasTipos;

  const COLOR_SIN_TIPO = [128, 128, 128];

  // Dibuja un astro en un buffer RGBA (Uint8Array de ancho * alto * 4).
  function generarTextura(astro, ancho = 512, alto = 256) {
    const tx = astro.textura;
    const semilla = semillaDe(astro.id);
    const rng = crearRng(semilla);
    const salida = new Uint8Array(ancho * alto * 4);
    const colorDelPixel = TIPOS.COLOR_POR_TIPO[tx.tipo];
    const contexto = {
      astro: astro,
      tx: tx,
      semilla: semilla,
      paleta: (tx.colores || []).map(hexARgb),
      oceano: (tx.oceano || []).map(hexARgb),
      tierraFirme: (tx.tierra || []).map(hexARgb),
      fijos: TIPOS.coloresFijos(astro),
      relieve: mapaCrateres(astro, ancho, alto),
      marcas: new Float32Array(ancho * alto),
      u: 0, v: 0, lat: 0, i: 0
    };
    if (tx.tipo === 'volcanico') {
      estamparVolcanes(contexto.marcas, ancho, alto, tx.volcanes || 0, rng);
    }
    recorrerPixeles(ancho, alto, function (u, v, i) {
      contexto.u = u;
      contexto.v = v;
      contexto.lat = Math.abs(v - 0.5) * 2; // 0 en el ecuador, 1 en los polos
      contexto.i = i;
      const c = colorDelPixel ? colorDelPixel(contexto) : COLOR_SIN_TIPO;
      for (let canal = 0; canal < 3; canal++) salida[i * 4 + canal] = clamp(Math.round(c[canal]), 0, 255);
      salida[i * 4 + 3] = 255;
    });
    return salida;
  }

  const API = { generarTextura: generarTextura };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    raiz.AstrosTexturasGenerar = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
