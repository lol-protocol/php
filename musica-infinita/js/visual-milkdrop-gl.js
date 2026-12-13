/*
 * MilkDrop en WebGL2: programas, texturas y el dibujo de cada cuadro.
 *
 * Solo navegador: se carga con <script> antes de visualizador.js, que enchufa estos métodos al
 * prototipo de Visualizador.
 */
(function (raiz) {
  'use strict';

  const { VS, FS_WARP, VS_LINEA, FS_LINEA, FS_PANTALLA, compilar } = raiz.VisualShaders;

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
      const aspecto = this.canvas.width / this.canvas.height;

      // 1) deformar el cuadro anterior
      gl.bindFramebuffer(gl.FRAMEBUFFER, destino.fb);
      gl.viewport(0, 0, destino.w, destino.h);
      gl.useProgram(this.pWarp.p);
      gl.activeTexture(gl.TEXTURE0);
      gl.bindTexture(gl.TEXTURE_2D, origen.tex);
      const u = this.pWarp.u;
      gl.uniform1i(u.previo, 0);
      gl.uniform1f(u.zoom, p.zoom);
      gl.uniform1f(u.rot, p.rot);
      gl.uniform1f(u.warp, p.warp * (1 + (this.energia || 0)));
      gl.uniform1f(u.warpFrec, p.warpFrec);
      gl.uniform1f(u.decay, p.decay);
      gl.uniform1f(u.tono, p.tono);
      gl.uniform1f(u.tiempo, ahora);
      gl.uniform1f(u.pulso, this.pulso);
      gl.uniform1f(u.caleido, p.caleido);
      gl.uniform1f(u.aspecto, aspecto);
      this.cuadrado(this.pWarp);

      // 2) la onda encima
      const h = ((this.matiz + this.deriva) % 360) / 60;
      const x = 1 - Math.abs((h % 2) - 1);
      const rgb = h < 1 ? [1, x, 0] : h < 2 ? [x, 1, 0] : h < 3 ? [0, 1, x] : h < 4 ? [0, x, 1] : h < 5 ? [x, 0, 1] : [1, 0, x];
      const n = this.armarOnda(Math.round(p.onda) % 4, ahora);
      gl.useProgram(this.pLinea.p);
      gl.uniform3f(this.pLinea.u.col, rgb[0], rgb[1], rgb[2]);
      gl.uniform1f(this.pLinea.u.aspecto, 1);
      gl.bindBuffer(gl.ARRAY_BUFFER, this.bufLinea);
      gl.bufferData(gl.ARRAY_BUFFER, this.datosLinea.subarray(0, n * 3), gl.STREAM_DRAW);
      const lp = gl.getAttribLocation(this.pLinea.p, 'p');
      const lb = gl.getAttribLocation(this.pLinea.p, 'b');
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

      // 3) a la pantalla
      gl.bindFramebuffer(gl.FRAMEBUFFER, null);
      gl.viewport(0, 0, this.canvas.width, this.canvas.height);
      gl.useProgram(this.pPantalla.p);
      gl.bindTexture(gl.TEXTURE_2D, destino.tex);
      gl.uniform1i(this.pPantalla.u.tex, 0);
      gl.uniform1f(this.pPantalla.u.brillo, p.brillo * (1 + this.pulso * 0.3));
      this.cuadrado(this.pPantalla);
      this.actual = 1 - this.actual;
    },
  };

  raiz.VisualMilkdropGl = { metodos: metodos };
})(typeof globalThis !== 'undefined' ? globalThis : this);
