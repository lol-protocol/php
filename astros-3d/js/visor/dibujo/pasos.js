/*
 * Los cuatro pasos con que se dibuja un astro, en orden: cuerpo, capa de nubes, anillos y halo (o corona).
 * Solo navegador (AstrosVisor.pasos). Cada paso recibe un objeto `c` con el contexto del cuadro:
 *   gl, gpu, recursos   WebGL, sus utilidades y los programas  ·  a  el astro  ·  prep  sus texturas en la GPU
 *   P, V, M, R          proyección, vista, modelo y rotación de la vista  ·  inclinacion, sentido, giro
 */
(function (raiz) {
  'use strict';

  const M4 = raiz.AstrosVisor.matrices;
  const { mult, rotX, rotY, escalar, rotacion3 } = M4;
  const SOMBRAS = raiz.AstrosSombras;

  const RADIO_NUBES = 1.012;     // la capa de nubes de la Tierra, apenas por encima de la superficie
  // Dirección hacia la luz, fija en la escena (el astro gira, la luz no).
  const LUZ = (function () { const v = [-0.6, 0.35, 0.75]; const n = Math.hypot(v[0], v[1], v[2]); return [v[0] / n, v[1] / n, v[2] / n]; })();

  function pasoCuerpo(c) {
    const { gl, gpu, recursos, a, prep, P, V, M } = c;
    const ubic = gpu.ubic;
    const prog = recursos.progCuerpo;
    gl.useProgram(prog);
    gl.uniformMatrix4fv(ubic(prog, 'uMVP'), false, mult(P, mult(V, M)));
    gl.uniformMatrix4fv(ubic(prog, 'uModelo'), false, M);
    gl.uniform3f(ubic(prog, 'uLuz'), LUZ[0], LUZ[1], LUZ[2]);
    gl.uniform1f(ubic(prog, 'uEmision'), a.categoria === 'sol' ? 1 : 0);
    gl.uniform1f(ubic(prog, 'uRelieveActivo'), prep.texRelieve ? 1 : 0);
    gl.uniform1f(ubic(prog, 'uAnilloActivo'), prep.geoAnillo ? 1 : 0);
    if (prep.geoAnillo) {
      const eje = SOMBRAS.ejeDeAnillos(a.inclinacion_eje_grados);
      gl.uniform3f(ubic(prog, 'uEjeAnillo'), eje[0], eje[1], eje[2]);
      gl.uniform1f(ubic(prog, 'uAnilloInterior'), a.textura.anillos.interior);
      gl.uniform1f(ubic(prog, 'uAnilloExterior'), a.textura.anillos.exterior);
    }
    gl.activeTexture(gl.TEXTURE0);
    gl.bindTexture(gl.TEXTURE_2D, prep.tex);
    gl.uniform1i(ubic(prog, 'uTex'), 0);
    gl.activeTexture(gl.TEXTURE1);
    gl.bindTexture(gl.TEXTURE_2D, prep.texAnillo || recursos.texVaciaRgba);
    gl.uniform1i(ubic(prog, 'uAnillo'), 1);
    gl.activeTexture(gl.TEXTURE2);
    gl.bindTexture(gl.TEXTURE_2D, prep.texRelieve || recursos.texVaciaRgba);
    gl.uniform1i(ubic(prog, 'uRelieve'), 2);
    gl.bindVertexArray(recursos.esfera.vao);
    gl.drawElements(gl.TRIANGLES, recursos.esfera.cuenta, gl.UNSIGNED_INT, 0);
  }

  // Capa de nubes: una esfera apenas más grande, con su propia deriva (solo se nota si el giro está activo).
  function pasoNubes(c) {
    const { gl, gpu, recursos, prep, P, V, inclinacion, sentido, giro } = c;
    const ubic = gpu.ubic;
    const prog = recursos.progNubes;
    gl.enable(gl.BLEND);
    gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA);
    gl.depthMask(false);
    gl.useProgram(prog);
    const Mn = mult(mult(rotX(inclinacion), rotY(giro * sentido * prep.derivaNubes)), escalar(RADIO_NUBES));
    gl.uniformMatrix4fv(ubic(prog, 'uMVP'), false, mult(P, mult(V, Mn)));
    gl.uniformMatrix4fv(ubic(prog, 'uModelo'), false, Mn);
    gl.uniform3f(ubic(prog, 'uLuz'), LUZ[0], LUZ[1], LUZ[2]);
    gl.activeTexture(gl.TEXTURE0);
    gl.bindTexture(gl.TEXTURE_2D, prep.texNubes);
    gl.uniform1i(ubic(prog, 'uTex'), 0);
    gl.bindVertexArray(recursos.esfera.vao);
    gl.drawElements(gl.TRIANGLES, recursos.esfera.cuenta, gl.UNSIGNED_INT, 0);
    gl.depthMask(true);
    gl.disable(gl.BLEND);
  }

  // Anillos (sin cara trasera: se ven por las dos caras)
  function pasoAnillos(c) {
    const { gl, gpu, recursos, prep, P, V, inclinacion } = c;
    const ubic = gpu.ubic;
    const prog = recursos.progAnillo;
    gl.disable(gl.CULL_FACE);
    gl.enable(gl.BLEND);
    gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA);
    gl.useProgram(prog);
    gl.uniform1f(ubic(prog, 'uBrillo'), prep.brilloAnillo);
    gl.uniform3f(ubic(prog, 'uLuz'), LUZ[0], LUZ[1], LUZ[2]);
    gl.uniformMatrix4fv(ubic(prog, 'uModelo'), false, rotX(inclinacion));
    gl.activeTexture(gl.TEXTURE1);
    gl.bindTexture(gl.TEXTURE_2D, prep.texAnillo);
    gl.uniform1i(ubic(prog, 'uAnillo'), 1);
    // Los anillos siguen la inclinación del planeta pero no su giro.
    gl.uniformMatrix4fv(ubic(prog, 'uMVP'), false, mult(P, mult(V, rotX(inclinacion))));
    gl.bindVertexArray(prep.geoAnillo.vao);
    gl.drawElements(gl.TRIANGLES, prep.geoAnillo.cuenta, gl.UNSIGNED_INT, 0);
    gl.enable(gl.CULL_FACE);
    gl.disable(gl.BLEND);
  }

  // Halo o corona: aditivo, sin escribir profundidad
  function pasoHalo(c) {
    const { gl, gpu, recursos, prep, P, V, R } = c;
    const ubic = gpu.ubic;
    const prog = recursos.progHalo;
    gl.enable(gl.BLEND);
    gl.blendFunc(gl.ONE, gl.ONE);
    gl.depthMask(false);
    gl.useProgram(prog);
    const Mh = escalar(prep.radioHalo);
    gl.uniformMatrix4fv(ubic(prog, 'uMVP'), false, mult(P, mult(V, Mh)));
    gl.uniformMatrix3fv(ubic(prog, 'uRotVista'), false, rotacion3(R));
    gl.uniform3fv(ubic(prog, 'uColor'), prep.halo);
    gl.uniform1f(ubic(prog, 'uPot'), prep.potHalo);
    gl.uniform1f(ubic(prog, 'uIntensidad'), prep.intensidadHalo);
    gl.bindVertexArray(recursos.esfera.vao);
    gl.drawElements(gl.TRIANGLES, recursos.esfera.cuenta, gl.UNSIGNED_INT, 0);
    gl.depthMask(true);
    gl.disable(gl.BLEND);
  }

  raiz.AstrosVisor.pasos = { pasoCuerpo: pasoCuerpo, pasoNubes: pasoNubes, pasoAnillos: pasoAnillos, pasoHalo: pasoHalo };
})(globalThis);
