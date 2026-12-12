/*
 * Utilidades de WebGL2 del visor: compilar shaders, enlazar programas, subir mallas y texturas a la GPU y
 * preguntar por los uniforms. Solo navegador (AstrosVisor.gpu). Se crea una vez por contexto: crearGpu(gl).
 */
(function (raiz) {
  'use strict';

  function crearGpu(gl) {
    function compilar(tipo, fuente) {
      const s = gl.createShader(tipo);
      gl.shaderSource(s, fuente);
      gl.compileShader(s);
      if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) {
        throw new Error('Shader: ' + gl.getShaderInfoLog(s));
      }
      return s;
    }

    function programa(vs, fs) {
      const p = gl.createProgram();
      gl.attachShader(p, compilar(gl.VERTEX_SHADER, vs));
      gl.attachShader(p, compilar(gl.FRAGMENT_SHADER, fs));
      gl.linkProgram(p);
      if (!gl.getProgramParameter(p, gl.LINK_STATUS)) {
        throw new Error('Programa: ' + gl.getProgramInfoLog(p));
      }
      return p;
    }

    // La ubicación de un uniform no cambia mientras el programa exista: se pregunta una vez, no en cada cuadro.
    const ubicaciones = new WeakMap();
    function ubic(prog, nombre) {
      let porNombre = ubicaciones.get(prog);
      if (!porNombre) {
        porNombre = new Map();
        ubicaciones.set(prog, porNombre);
      }
      if (!porNombre.has(nombre)) porNombre.set(nombre, gl.getUniformLocation(prog, nombre));
      return porNombre.get(nombre);
    }

    // Sube una malla de js/visor/geometria.js ({ vertices, indices, paso }) a la GPU.
    function subirMalla(malla) {
      const paso = malla.paso;
      const vao = gl.createVertexArray();
      gl.bindVertexArray(vao);
      const vbo = gl.createBuffer();
      gl.bindBuffer(gl.ARRAY_BUFFER, vbo);
      gl.bufferData(gl.ARRAY_BUFFER, malla.vertices, gl.STATIC_DRAW);
      gl.enableVertexAttribArray(0);
      gl.vertexAttribPointer(0, 3, gl.FLOAT, false, paso * 4, 0);
      gl.enableVertexAttribArray(1);
      gl.vertexAttribPointer(1, 2, gl.FLOAT, false, paso * 4, 12);
      const ibo = gl.createBuffer();
      gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, ibo);
      gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, malla.indices, gl.STATIC_DRAW);
      gl.bindVertexArray(null);
      return { vao: vao, cuenta: malla.indices.length, vbo: vbo, ibo: ibo };
    }

    function liberarMalla(malla) {
      if (!malla) return;
      gl.deleteVertexArray(malla.vao);
      gl.deleteBuffer(malla.vbo);
      gl.deleteBuffer(malla.ibo);
    }

    function subirTextura(pixeles, ancho, alto, repetirX) {
      const tex = gl.createTexture();
      gl.bindTexture(gl.TEXTURE_2D, tex);
      gl.pixelStorei(gl.UNPACK_ALIGNMENT, 1);
      gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA8, ancho, alto, 0, gl.RGBA, gl.UNSIGNED_BYTE, pixeles);
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, repetirX ? gl.REPEAT : gl.CLAMP_TO_EDGE);
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
      gl.generateMipmap(gl.TEXTURE_2D);
      return tex;
    }

    return { programa: programa, ubic: ubic, subirMalla: subirMalla, liberarMalla: liberarMalla, subirTextura: subirTextura };
  }

  (raiz.AstrosVisor = raiz.AstrosVisor || {}).gpu = { crearGpu: crearGpu };
})(globalThis);
