/*
 * MilkDrop en WebGL2: programas, texturas y el dibujo de cada cuadro.
 *
 * Solo navegador: se carga con <script> antes de visualizador.js, que enchufa estos métodos al
 * prototipo de Visualizador.
 */
(function (raiz) {
  'use strict';

  const { VS, FS_WARP, VS_LINEA, FS_LINEA, FS_PANTALLA, compilar } = raiz.VisualShaders;

  /** Deforma el cuadro anterior (la textura de origen) hacia la textura de destino, según el ajuste. */
  function deformar(yo, gl, p, ahora, origen, destino) {
    gl.bindFramebuffer(gl.FRAMEBUFFER, destino.fb);
    gl.viewport(0, 0, destino.w, destino.h);
    gl.useProgram(yo.pWarp.p);
    gl.activeTexture(gl.TEXTURE0);
    gl.bindTexture(gl.TEXTURE_2D, origen.tex);
    const u = yo.pWarp.u;
    gl.uniform1i(u.previo, 0);
    gl.uniform1f(u.zoom, p.zoom);
    gl.uniform1f(u.rot, p.rot);
    gl.uniform1f(u.warp, p.warp * (1 + (yo.energia || 0)));
    gl.uniform1f(u.warpFrec, p.warpFrec);
    gl.uniform1f(u.decay, p.decay);
    gl.uniform1f(u.tono, p.tono);
    gl.uniform1f(u.tiempo, ahora);
    gl.uniform1f(u.pulso, yo.pulso);
    gl.uniform1f(u.caleido, p.caleido);
    gl.uniform1f(u.aspecto, yo.canvas.width / yo.canvas.height);
    yo.cuadrado(yo.pWarp);
  }

  /** El color de la onda: el matiz de la música (con su deriva) pasado a rojo, verde y azul. */
  function colorDeOnda(matiz, deriva) {
    const h = ((matiz + deriva) % 360) / 60;
    const x = 1 - Math.abs((h % 2) - 1);
    return h < 1 ? [1, x, 0] : h < 2 ? [x, 1, 0] : h < 3 ? [0, 1, x] : h < 4 ? [0, x, 1] : h < 5 ? [x, 0, 1] : [1, 0, x];
  }

  /** Dibuja la onda (una línea y sus puntos, sumando luz) sobre el cuadro ya deformado. */
  function dibujarOnda(yo, gl, p, ahora) {
    const rgb = colorDeOnda(yo.matiz, yo.deriva);
    const n = yo.armarOnda(Math.round(p.onda) % 4, ahora);
    gl.useProgram(yo.pLinea.p);
    gl.uniform3f(yo.pLinea.u.col, rgb[0], rgb[1], rgb[2]);
    gl.uniform1f(yo.pLinea.u.aspecto, 1);
    gl.bindBuffer(gl.ARRAY_BUFFER, yo.bufLinea);
    gl.bufferData(gl.ARRAY_BUFFER, yo.datosLinea.subarray(0, n * 3), gl.STREAM_DRAW);
    const lp = gl.getAttribLocation(yo.pLinea.p, 'p');
    const lb = gl.getAttribLocation(yo.pLinea.p, 'b');
    gl.enableVertexAttribArray(lp);
    gl.vertexAttribPointer(lp, 2, gl.FLOAT, false, 12, 0);
    gl.enableVertexAttribArray(lb);
    gl.vertexAttribPointer(lb, 1, gl.FLOAT, false, 12, 8);
    gl.enable(gl.BLEND);
    gl.blendFunc(gl.ONE, gl.ONE);
    gl.drawArrays(gl.LINE_STRIP, 0, n);
    gl.drawArrays(gl.POINTS, 0, n);
    gl.disable(gl.BLEND);
    gl.disableVertexAttribArray(lp);
    gl.disableVertexAttribArray(lb);
  }

  /** Pasa el cuadro ya compuesto (la textura de destino) a la pantalla, con el brillo del ajuste. */
  function aPantalla(yo, gl, p, destino) {
    gl.bindFramebuffer(gl.FRAMEBUFFER, null);
    gl.viewport(0, 0, yo.canvas.width, yo.canvas.height);
    gl.useProgram(yo.pPantalla.p);
    gl.bindTexture(gl.TEXTURE_2D, destino.tex);
    gl.uniform1i(yo.pPantalla.u.tex, 0);
    gl.uniform1f(yo.pPantalla.u.brillo, p.brillo * (1 + yo.pulso * 0.3));
    yo.cuadrado(yo.pPantalla);
  }

  const metodos = {
    iniciarGl: function () {
      let gl;
      try {
        gl = this.canvas.getContext('webgl2', { antialias: false, preserveDrawingBuffer: false });
      } catch (e) {
        gl = null;
      }
      if (!gl) {
        this.sinGl = true;
        return;
      }
      try {
        this.gl = gl;
        this.pWarp = compilar(gl, VS, FS_WARP);
        this.pLinea = compilar(gl, VS_LINEA, FS_LINEA);
        this.pPantalla = compilar(gl, VS, FS_PANTALLA);
        this.quad = gl.createBuffer();
        gl.bindBuffer(gl.ARRAY_BUFFER, this.quad);
        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);
        this.bufLinea = gl.createBuffer();
        this.datosLinea = new Float32Array(2048 * 3);
        this.crearTexturas();
      } catch (e) {
        console.warn('WebGL2 no disponible para la MilkDrop:', e);
        this.gl = null;
        this.sinGl = true;
      }
    },

    crearTexturas: function () {
      const gl = this.gl;
      // a media resolución: se ve igual (es borroso por naturaleza) y cuesta un cuarto
      const w = Math.max(64, this.canvas.width >> 1);
      const h = Math.max(64, this.canvas.height >> 1);
      if (this.texs) for (const t of this.texs) { gl.deleteTexture(t.tex); gl.deleteFramebuffer(t.fb); }
      this.texs = [];
      for (let i = 0; i < 2; i++) {
        const tex = gl.createTexture();
        gl.bindTexture(gl.TEXTURE_2D, tex);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA8, w, h, 0, gl.RGBA, gl.UNSIGNED_BYTE, null);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.MIRRORED_REPEAT);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.MIRRORED_REPEAT);
        const fb = gl.createFramebuffer();
        gl.bindFramebuffer(gl.FRAMEBUFFER, fb);
        gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, tex, 0);
        gl.clearColor(0, 0, 0, 1);
        gl.clear(gl.COLOR_BUFFER_BIT);
        this.texs.push({ tex: tex, fb: fb, w: w, h: h });
      }
      gl.bindFramebuffer(gl.FRAMEBUFFER, null);
      this.actual = 0;
    },

    cuadrado: function (prog) {
      const gl = this.gl;
      gl.bindBuffer(gl.ARRAY_BUFFER, this.quad);
      const loc = gl.getAttribLocation(prog.p, 'p');
      gl.enableVertexAttribArray(loc);
      gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);
      gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
      gl.disableVertexAttribArray(loc);
    },

    dibujarGl: function () {
      const gl = this.gl;
      if (gl.isContextLost()) return;
      const p = this.interpolarPreset();
      const ahora = (performance.now() - this.t0) / 1000;
      // cambio de ajuste cada 30 s aunque no cambie la sección
      if (!this.fijo && performance.now() - this.cambioPreset > (this.movimientoReducido ? 60000 : 30000)) this.siguientePreset();
      const origen = this.texs[this.actual];
      const destino = this.texs[1 - this.actual];
      deformar(this, gl, p, ahora, origen, destino); // 1) deformar el cuadro anterior
      dibujarOnda(this, gl, p, ahora); // 2) la onda encima
      aPantalla(this, gl, p, destino); // 3) a la pantalla
      this.actual = 1 - this.actual;
    },
  };

  raiz.VisualMilkdropGl = { metodos: metodos };
})(typeof globalThis !== 'undefined' ? globalThis : this);
