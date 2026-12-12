/*
 * Geometría del visor: los vértices y los índices de la esfera y del anillo, sin tocar WebGL (js/visor/gpu.js
 * los sube). Funciones puras: corren en el navegador (<script>, como AstrosVisor.geometria) y en Node (require).
 * Cada malla es { vertices, indices, paso }: vértices intercalados (x, y, z, u, v) y los índices de sus triángulos.
 */
(function (raiz) {
  'use strict';

  // Datos de una esfera unitaria con UV equirectangulares. El eje de giro es Y (los polos están en Y).
  // Los triángulos se orientan para que la cara de fuera sea la de frente (CCW).
  function datosDeEsfera(nLat, nLon) {
    const datos = [];
    for (let i = 0; i <= nLat; i++) {
      const lat = -Math.PI / 2 + (i / nLat) * Math.PI;
      const cl = Math.cos(lat), sl = Math.sin(lat);
      for (let j = 0; j <= nLon; j++) {
        const lon = (j / nLon) * 2 * Math.PI;
        const x = Math.cos(lon) * cl, y = sl, z = Math.sin(lon) * cl;
        datos.push(x, y, z, j / nLon, i / nLat);
      }
    }
    const indices = [];
    const fila = nLon + 1;
    const pos = (k) => [datos[k * 5], datos[k * 5 + 1], datos[k * 5 + 2]];
    for (let i = 0; i < nLat; i++) {
      for (let j = 0; j < nLon; j++) {
        const a = i * fila + j, b = a + 1, c = a + fila, d = c + 1;
        for (const tri of [[a, c, b], [b, c, d]]) {
          const [p0, p1, p2] = tri.map(pos);
          const u = [p1[0] - p0[0], p1[1] - p0[1], p1[2] - p0[2]];
          const v = [p2[0] - p0[0], p2[1] - p0[1], p2[2] - p0[2]];
          const n = [u[1] * v[2] - u[2] * v[1], u[2] * v[0] - u[0] * v[2], u[0] * v[1] - u[1] * v[0]];
          const dentro = n[0] * p0[0] + n[1] * p0[1] + n[2] * p0[2];
          if (dentro >= 0) indices.push(tri[0], tri[1], tri[2]);
          else indices.push(tri[0], tri[2], tri[1]);
        }
      }
    }
    return { vertices: new Float32Array(datos), indices: new Uint32Array(indices), paso: 5 };
  }

  // Datos de un anillo plano en el plano XZ, de radio interior a exterior, con u radial y v = 0.5.
  function datosDeAnillo(interior, exterior) {
    const n = 256;
    const datos = [];
    for (let i = 0; i <= n; i++) {
      const a = (i / n) * 2 * Math.PI;
      const c = Math.cos(a), s = Math.sin(a);
      datos.push(interior * c, 0, interior * s, 0, 0.5);
      datos.push(exterior * c, 0, exterior * s, 1, 0.5);
    }
    const indices = [];
    for (let i = 0; i < n; i++) {
      const a = i * 2;
      indices.push(a, a + 1, a + 2, a + 1, a + 3, a + 2);
    }
    return { vertices: new Float32Array(datos), indices: new Uint32Array(indices), paso: 5 };
  }

  const API = { datosDeEsfera: datosDeEsfera, datosDeAnillo: datosDeAnillo };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    (raiz.AstrosVisor = raiz.AstrosVisor || {}).geometria = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
