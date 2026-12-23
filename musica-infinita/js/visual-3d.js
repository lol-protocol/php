/*
 * Visualizaciones con profundidad: Lissajous 3D y túnel de anillos.
 *
 * Solo navegador: se carga con <script> antes de visualizador.js, que enchufa estos métodos al
 * prototipo de Visualizador.
 */
(function (raiz) {
  'use strict';

  const { acotar } = raiz.Utilidades;
  const VP = raiz.VisualPuro;

  const metodos = {
    dibujarLissajous3d: function () {
      const c = this.c2d;
      const W = this.canvas.width;
      const H = this.canvas.height;
      c.globalCompositeOperation = 'destination-out';
      c.fillStyle = 'rgba(0,0,0,0.22)';
      c.fillRect(0, 0, W, H);
      // gira despacio, y más con la energía de los graves
      this.angulo.y += (0.006 + (this.energia || 0) * 0.03 + this.pulso * 0.02) * (this.movimientoReducido ? 0.3 : 1);
      this.angulo.x = 0.5 + Math.sin(this.angulo.y * 0.37) * 0.35;
      const gan = VP.gananciaAuto(this.ondaI, this.ondaD);
      VP.curvaLissajous3d(this.ondaI, this.ondaD, 256, this.angulo.x, this.angulo.y, gan, this.puntos3d, 3.2);
      // la curva cambia entera con cada cuadro de la señal: se promedia con el cuadro anterior para que
      // la imagen no parpadee (medido: sin esto llegaba a 3 destellos por segundo, el tope de la norma)
      if (!this.puntos3dPrevios) this.puntos3dPrevios = new Float32Array(this.puntos3d);
      const peso = this.movimientoReducido ? 0.2 : 0.4; // cuánto entra del cuadro nuevo
      for (let i = 0; i < this.puntos3d.length; i++) {
        this.puntos3d[i] = this.puntos3dPrevios[i] + (this.puntos3d[i] - this.puntos3dPrevios[i]) * peso;
        this.puntos3dPrevios[i] = this.puntos3d[i];
      }
      const n = this.ondaI.length;
      const R = Math.min(W, H) * 0.42;
      c.globalCompositeOperation = 'lighter';
      c.lineWidth = Math.max(1.2, W / 700);
      c.lineJoin = 'round';
      // por tramos: cada tramo con su color según la profundidad (lo cercano, más claro)
      const paso = 16;
      for (let i = 0; i + paso < n; i += paso - 1) {
        const z = this.puntos3d[(i + paso / 2) * 3 + 2];
        const prof = acotar(0.5 - z * 0.5, 0, 1);
        c.strokeStyle = 'hsla(' + ((this.matiz + this.deriva + z * 60 + 360) % 360).toFixed(1) + ',90%,' + (45 + prof * 30).toFixed(1) + '%,' + (0.35 + prof * 0.5).toFixed(2) + ')';
        c.beginPath();
        for (let k = 0; k <= paso; k++) {
          const x = W / 2 + this.puntos3d[(i + k) * 3] * R;
          const y = H / 2 - this.puntos3d[(i + k) * 3 + 1] * R;
          if (k) c.lineTo(x, y);
          else c.moveTo(x, y);
        }
        c.stroke();
      }
      // los ejes, apenas
      c.strokeStyle = 'rgba(255,255,255,0.12)';
      c.lineWidth = 1;
      for (const e of [[1, 0, 0], [0, 1, 0], [0, 0, 1]]) {
        const a = VP.proyectar(e[0] * 0.8, e[1] * 0.8, e[2] * 0.8, this.angulo.x, this.angulo.y, 3.2);
        const b = VP.proyectar(-e[0] * 0.8, -e[1] * 0.8, -e[2] * 0.8, this.angulo.x, this.angulo.y, 3.2);
        c.beginPath();
        c.moveTo(W / 2 + a.x * R, H / 2 - a.y * R);
        c.lineTo(W / 2 + b.x * R, H / 2 - b.y * R);
        c.stroke();
      }
      c.globalCompositeOperation = 'source-over';
    },

    dibujarTunel: function () {
      const c = this.c2d;
      const W = this.canvas.width;
      const H = this.canvas.height;
      const ya = performance.now();
      const dt = Math.min(0.1, (ya - this.ultimoCuadro) / 1000);
      this.ultimoCuadro = ya;
      const calma = this.movimientoReducido ? 0.3 : 1;
      // los graves aceleran el túnel; el bombo lo empuja un poco
      VP.pasoTunel(this.tunel, dt, (0.14 + (this.energia || 0) * 0.45 + this.pulso * 0.25) * calma);
      c.globalCompositeOperation = 'destination-out';
      c.fillStyle = 'rgba(0,0,0,0.35)';
      c.fillRect(0, 0, W, H);
      const lados = 8;
      const v = this.barrasSuaves('barrasTunel', lados, 40, 12000);
      const Rmax = Math.hypot(W, H) * 0.55;
      c.globalCompositeOperation = 'lighter';
      c.lineJoin = 'round';
      // del fondo (z chico) al frente: lo cercano se dibuja encima
      const orden = Array.from(this.tunel.z).sort(function (a, b) { return a - b; });
      for (const z of orden) {
        const a = VP.anilloTunel(z);
        if (a.alfa <= 0.01) continue;
        const R = Rmax * a.r;
        const giro = this.tunel.giro * 0.5 + z * 1.2 * calma;
        c.strokeStyle = 'hsla(' + ((this.matiz + this.deriva * 0.6 + z * 90) % 360).toFixed(1) + ',88%,' + (42 + z * 24).toFixed(1) + '%,' + (a.alfa * 0.8).toFixed(2) + ')';
        c.lineWidth = Math.max(1, (Math.min(W, H) / 120) * (0.4 + z * 2.2));
        c.beginPath();
        for (let k = 0; k <= lados; k++) {
          // el espectro abulta cada vértice: cada lado del túnel baila con una banda
          const r = R * (1 + 0.22 * v[k % lados] * (0.4 + z));
          const ang = giro + (k / lados) * Math.PI * 2;
          const x = W / 2 + Math.cos(ang) * r;
          const y = H / 2 + Math.sin(ang) * r;
          if (k) c.lineTo(x, y);
          else c.moveTo(x, y);
        }
        c.stroke();
      }
      c.globalCompositeOperation = 'source-over';
    },
  };

  raiz.Visual3d = { metodos: metodos };
})(typeof globalThis !== 'undefined' ? globalThis : this);
