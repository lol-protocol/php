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
  const RADIO_HALO = 1.06;
  const RADIO_CORONA = 1.32;
  // Máximo de astros con sus texturas en la GPU a la vez. Cada uno ocupa de 5 a 8 MB; sin tope, recorrer los
  // 52 las dejaba todas ocupadas. Al pasar del máximo se libera el astro menos usado.
  const MAXIMO_ASTROS_EN_GPU = 8;

  function colorRgb(hex) {
    return T.hexARgb(hex).map(c => c / 255);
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
      const entrada = {};
      const px = T.generarTextura(a, ANCHO_TEXTURA, ALTO_TEXTURA);
      entrada.tex = gpu.subirTextura(px, ANCHO_TEXTURA, ALTO_TEXTURA, true);

      const tx = a.textura;
      const normales = T.generarNormales(a, ANCHO_TEXTURA, ALTO_TEXTURA);
      if (normales) entrada.texRelieve = gpu.subirTextura(normales, ANCHO_TEXTURA, ALTO_TEXTURA, true);
      const capaNubes = T.generarCapaNubes(a, ANCHO_TEXTURA, ALTO_TEXTURA);
      if (capaNubes) {
        entrada.texNubes = gpu.subirTextura(capaNubes, ANCHO_TEXTURA, ALTO_TEXTURA, true);
        entrada.derivaNubes = tx.capa_nubes.deriva == null ? 1 : tx.capa_nubes.deriva;
      }
      if (a.categoria === 'sol') {
        entrada.halo = (tx.color ? T.hexARgb(tx.color) : T.temperaturaARgb(a.temperatura_superficial_k)).map(c => c / 255);
        entrada.intensidadHalo = 0.55;
        entrada.potHalo = 3.0;
        entrada.radioHalo = RADIO_CORONA;
      } else if (tx.halo) {
        entrada.halo = colorRgb(tx.halo);
        entrada.intensidadHalo = 0.55;
        entrada.potHalo = 3.2;
        entrada.radioHalo = RADIO_HALO;
      }
      if (tx.anillos) {
        const anillo = tx.anillos;
        entrada.geoAnillo = gpu.subirMalla(V.geometria.datosDeAnillo(anillo.interior, anillo.exterior));
        entrada.texAnillo = gpu.subirTextura(T.generarAnillo(anillo, 512, anillo.opacidad == null ? 1 : anillo.opacidad), 512, 1, false);
        entrada.brilloAnillo = a.id === 'urano' ? 0.7 : 0.95;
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
