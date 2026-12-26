/*
 * Dibuja un cuadro: limpia el lienzo, calcula las matrices del astro actual y encadena los pasos de
 * js/visor/dibujo/pasos.js. Solo navegador (AstrosVisor.dibujante).
 */
(function (raiz) {
  'use strict';

  const { mult, rotX, rotY, inclinadoYGirado, trasladar, perspectiva } = raiz.AstrosVisor.matrices;
  const { pasoCuerpo, pasoNubes, pasoAnillos, pasoHalo } = raiz.AstrosVisor.pasos;
  const ORIENTACION = raiz.AstrosOrientacion;

  // `contexto` es { gl, perdido }; `estado` es el del visor (astro actual, cámara, giro); `astrosEnGpu.preparar(a)`
  // da las texturas del astro.
  function crearDibujante(canvas, contexto, gpu, recursos, estado, astrosEnGpu) {
    function ajustarTamano() {
      const dpr = Math.min(window.devicePixelRatio || 1, 2);
      const w = Math.round(canvas.clientWidth * dpr);
      const h = Math.round(canvas.clientHeight * dpr);
      if (canvas.width !== w || canvas.height !== h) {
        canvas.width = w;
        canvas.height = h;
      }
    }

    function dibujar() {
      const gl = contexto.gl;
      if (!gl || !estado.actual || contexto.perdido) return;
      ajustarTamano();
      if (canvas.width === 0 || canvas.height === 0) return;   // lienzo oculto o sin tamaño: la proyección saldría NaN
      gl.viewport(0, 0, canvas.width, canvas.height);
      gl.clearColor(0.02, 0.025, 0.04, 1);
      gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
      gl.enable(gl.DEPTH_TEST);
      gl.enable(gl.CULL_FACE);
      gl.cullFace(gl.BACK);
      gl.disable(gl.BLEND);

      const a = estado.actual;
      const prep = astrosEnGpu.preparar(a);
      const P = perspectiva(0.75, canvas.width / canvas.height, 0.05, 50);
      const R = mult(rotX(estado.pitch), rotY(estado.yaw));
      const V = mult(trasladar(-estado.distancia), R);
      const inclinacion = ((a.inclinacion_eje_grados || 0) * Math.PI) / 180;
      const sentido = ORIENTACION.sentidoDeGiro(a.periodo_rotacion_h, a.inclinacion_eje_grados);
      const M = inclinadoYGirado(inclinacion, estado.giro * sentido);

      const c = { gl: gl, gpu: gpu, recursos: recursos, a: a, prep: prep, P: P, V: V, M: M, R: R,
        inclinacion: inclinacion, sentido: sentido, giro: estado.giro };
      pasoCuerpo(c);
      if (prep.texNubes) pasoNubes(c);
      if (prep.geoAnillo) pasoAnillos(c);
      if (prep.halo) pasoHalo(c);
      gl.bindVertexArray(null);
    }

    return { dibujar: dibujar };
  }

  raiz.AstrosVisor.dibujante = { crearDibujante: crearDibujante };
})(globalThis);
