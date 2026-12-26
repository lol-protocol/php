/*
 * Las texturas y la geometría de cada astro en la GPU, creadas una vez por astro y guardadas en una caché LRU.
 * Solo navegador (AstrosVisor.astrosEnGpu).
 */
(function (raiz) {
  'use strict';

  const T = raiz.AstrosTexturas;
  const CACHE = raiz.AstrosCache;
  const V = raiz.AstrosVisor;

  const ANCHO_TEXTURA = 1024;
  const ALTO_TEXTURA = 512;
  const ANCHO_ANILLO = 512;            // la textura de un anillo es una franja de 1 píxel de alto
  const BRILLO_ANILLO = 0.95;          // si el astro no trae textura.anillos.brillo
  const RADIO_HALO = 1.06;
  const RADIO_CORONA = 1.32;
  // Máximo de astros con sus texturas en la GPU a la vez. Cada uno ocupa de 5 a 8 MB; sin tope, recorrer los
  // 52 las dejaba todas ocupadas. Al pasar del máximo se libera el astro menos usado.
  const MAXIMO_ASTROS_EN_GPU = 8;

  // El brillo del borde: la corona de una estrella (de su color o del de su temperatura), el halo de un cuerpo con
  // atmósfera, o nada.
  function haloDe(a) {
    const tx = a.textura;
    const esSol = a.categoria === 'sol';
    if (!esSol && !tx.halo) return {};
    const hex = esSol ? tx.color : tx.halo;
    const rgb = hex ? T.hexARgb(hex) : T.temperaturaARgb(a.temperatura_superficial_k);
    return {
      halo: rgb.map(c => c / 255),
      intensidadHalo: 0.55,
      potHalo: esSol ? 3.0 : 3.2,
      radioHalo: esSol ? RADIO_CORONA : RADIO_HALO
    };
  }

  // `contexto` es { gl, perdido }: con el contexto perdido, las texturas ya no existen y no hay nada que liberar.
  function crearAstrosEnGpu(gl, gpu, contexto) {
    function liberarAstro(id, entrada) {
      if (!gl || contexto.perdido) return;
      for (const tex of [entrada.tex, entrada.texRelieve, entrada.texNubes, entrada.texAnillo]) {
        if (tex) gl.deleteTexture(tex);
      }
      gpu.liberarMalla(entrada.geoAnillo);
    }

    const cache = CACHE.crearCacheLru(MAXIMO_ASTROS_EN_GPU, liberarAstro);

    function prepararAstro(a) {
      const previa = cache.obtener(a.id);
      if (previa) return previa;
      // Sube a la GPU lo que dibuja `generar` (o nada, si este astro no lleva esa capa).
      const subirMapa = function (generar) {
        const pixeles = generar(a, ANCHO_TEXTURA, ALTO_TEXTURA);
        return pixeles ? gpu.subirTextura(pixeles, ANCHO_TEXTURA, ALTO_TEXTURA, true) : null;
      };
      const entrada = haloDe(a);
      entrada.tex = subirMapa(T.generarTextura);

      const tx = a.textura;
      entrada.texRelieve = subirMapa(T.generarNormales);
      entrada.texNubes = subirMapa(T.generarCapaNubes);
      if (entrada.texNubes) entrada.derivaNubes = tx.capa_nubes.deriva == null ? 1 : tx.capa_nubes.deriva;
      if (tx.anillos) {
        const anillo = tx.anillos;
        entrada.geoAnillo = gpu.subirMalla(V.geometria.datosDeAnillo(anillo.interior, anillo.exterior));
        entrada.texAnillo = gpu.subirTextura(T.generarAnillo(anillo, ANCHO_ANILLO, anillo.opacidad == null ? 1 : anillo.opacidad), ANCHO_ANILLO, 1, false);
        entrada.brilloAnillo = anillo.brillo == null ? BRILLO_ANILLO : anillo.brillo;
      }
      cache.poner(a.id, entrada);
      return entrada;
    }

    return {
      preparar: prepararAstro,
      estaListo: function (id) { return cache.tiene(id); },
      vaciar: function () { cache.vaciar(); }
    };
  }

  V.astrosEnGpu = { crearAstrosEnGpu: crearAstrosEnGpu };
})(globalThis);
