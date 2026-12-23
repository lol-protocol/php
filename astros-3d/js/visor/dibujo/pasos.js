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

  // Las matrices del vértice: la del modelo y la que lo lleva hasta la pantalla.
  function ponerMatrices(c, prog, modelo) {
    c.gl.uniformMatrix4fv(c.gpu.ubic(prog, 'uMVP'), false, mult(c.P, mult(c.V, modelo)));
    c.gl.uniformMatrix4fv(c.gpu.ubic(prog, 'uModelo'), false, modelo);
  }

  function ponerTextura(c, prog, nombre, unidad, textura) {
    c.gl.activeTexture(c.gl.TEXTURE0 + unidad);
    c.gl.bindTexture(c.gl.TEXTURE_2D, textura);
    c.gl.uniform1i(c.gpu.ubic(prog, nombre), unidad);
  }

  function dibujarMalla(gl, malla) {
    gl.bindVertexArray(malla.vao);
    gl.drawElements(gl.TRIANGLES, malla.cuenta, gl.UNSIGNED_INT, 0);
  }

  function pasoCuerpo(c) {
    const { gl, gpu, recursos, a, prep, M } = c;
    const ubic = gpu.ubic;
    const prog = recursos.progCuerpo;
    gl.useProgram(prog);
    ponerMatrices(c, prog, M);
    gl.uniform3fv(ubic(prog, 'uLuz'), LUZ);
    gl.uniform1f(ubic(prog, 'uEmision'), a.categoria === 'sol' ? 1 : 0);
    gl.uniform1f(ubic(prog, 'uRelieveActivo'), prep.texRelieve ? 1 : 0);
    gl.uniform1f(ubic(prog, 'uAnilloActivo'), prep.geoAnillo ? 1 : 0);
    if (prep.geoAnillo) {
      const eje = SOMBRAS.ejeDeAnillos(a.inclinacion_eje_grados);
      gl.uniform3fv(ubic(prog, 'uEjeAnillo'), eje);
      gl.uniform1f(ubic(prog, 'uAnilloInterior'), a.textura.anillos.interior);
      gl.uniform1f(ubic(prog, 'uAnilloExterior'), a.textura.anillos.exterior);
    }
    ponerTextura(c, prog, 'uTex', 0, prep.tex);
    ponerTextura(c, prog, 'uAnillo', 1, prep.texAnillo || recursos.texVaciaRgba);
    ponerTextura(c, prog, 'uRelieve', 2, prep.texRelieve || recursos.texVaciaRgba);
    dibujarMalla(gl, recursos.esfera);
  }

  // Capa de nubes: una esfera apenas más grande, con su propia deriva (solo se nota si el giro está activo).
  function pasoNubes(c) {
    const { gl, gpu, recursos, prep, inclinacion, sentido, giro } = c;
    const ubic = gpu.ubic;
    const prog = recursos.progNubes;
    gl.enable(gl.BLEND);
    gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA);
    gl.depthMask(false);
    gl.useProgram(prog);
    const Mn = mult(mult(rotX(inclinacion), rotY(giro * sentido * prep.derivaNubes)), escalar(RADIO_NUBES));
    ponerMatrices(c, prog, Mn);
    gl.uniform3fv(ubic(prog, 'uLuz'), LUZ);
    ponerTextura(c, prog, 'uTex', 0, prep.texNubes);
    dibujarMalla(gl, recursos.esfera);
    gl.depthMask(true);
    gl.disable(gl.BLEND);
  }

  // Anillos (sin cara trasera: se ven por las dos caras)
  function pasoAnillos(c) {
    const { gl, gpu, recursos, prep, inclinacion } = c;
    const ubic = gpu.ubic;
    const prog = recursos.progAnillo;
    gl.disable(gl.CULL_FACE);
    gl.enable(gl.BLEND);
    gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA);
    gl.useProgram(prog);
    gl.uniform1f(ubic(prog, 'uBrillo'), prep.brilloAnillo);
    gl.uniform3fv(ubic(prog, 'uLuz'), LUZ);
    ponerTextura(c, prog, 'uAnillo', 1, prep.texAnillo);
    // Los anillos siguen la inclinación del planeta pero no su giro.
    ponerMatrices(c, prog, rotX(inclinacion));
    dibujarMalla(gl, prep.geoAnillo);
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
    dibujarMalla(gl, recursos.esfera);
    gl.depthMask(true);
    gl.disable(gl.BLEND);
  }

  raiz.AstrosVisor.pasos = { pasoCuerpo: pasoCuerpo, pasoNubes: pasoNubes, pasoAnillos: pasoAnillos, pasoHalo: pasoHalo };
})(globalThis);
