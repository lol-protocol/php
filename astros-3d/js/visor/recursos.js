/*
 * Los recursos de GPU que no dependen del astro: los cuatro programas de shaders, la esfera compartida y una
 * textura vacía. Solo navegador (AstrosVisor.recursos). `inicializar()` los crea (y los vuelve a crear si el
 * navegador restaura el contexto WebGL).
 */
(function (raiz) {
  'use strict';

  const V = raiz.AstrosVisor;

  function crearRecursos(gpu) {
    const { VS_CUERPO, FS_CUERPO, FS_NUBES } = V.shadersCuerpo;
    const { VS_HALO, FS_HALO, VS_ANILLO, FS_ANILLO } = V.shadersHaloYAnillo;
    const recursos = {
      progCuerpo: null,
      progHalo: null,
      progAnillo: null,
      progNubes: null,
      esfera: null,
      texVaciaRgba: null,
      // geoHalo: @deprecated desde que el halo se dibuja con la misma esfera que el cuerpo; no se usa. Se conserva
      // por la regla del repo (no se borra código sin uso).
      geoHalo: null,
      inicializar: function () {
        recursos.progCuerpo = gpu.programa(VS_CUERPO, FS_CUERPO);
        recursos.progHalo = gpu.programa(VS_HALO, FS_HALO);
        recursos.progAnillo = gpu.programa(VS_ANILLO, FS_ANILLO);
        recursos.progNubes = gpu.programa(VS_CUERPO, FS_NUBES);
        // Texturas de 1 píxel para los samplers que un astro no usa (sin anillos o sin relieve): nunca quedan sin asignar.
        recursos.texVaciaRgba = gpu.subirTextura(new Uint8Array([0, 0, 0, 0]), 1, 1, false);
        recursos.esfera = gpu.subirMalla(V.geometria.datosDeEsfera(96, 192));
      }
    };
    return recursos;
  }

  V.recursos = { crearRecursos: crearRecursos };
})(globalThis);
