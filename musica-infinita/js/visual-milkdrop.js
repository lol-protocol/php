/*
 * MilkDrop: la versión en canvas 2D (respaldo), el paso de un ajuste a otro y la forma de la onda.
 *
 * Solo navegador: se carga con <script> antes de visualizador.js, que enchufa estos métodos al
 * prototipo de Visualizador.
 */
(function (raiz) {
  'use strict';

  const VP = raiz.VisualPuro;

  const CLAVES_PRESET = VP.CLAVES_NUMERICAS.concat(['onda', 'caleido']);

  const metodos = {
    dibujarMilkdrop2d: function () {
      if (!this.c2d) this.c2d = this.canvas.getContext('2d');
      const c = this.c2d;
      const W = this.canvas.width;
      const H = this.canvas.height;
      const p = this.interpolarPreset();
      c.save();
      c.globalAlpha = p.decay;
      c.translate(W / 2, H / 2);
      c.rotate(p.rot * (1 + this.pulso));
      const z = p.zoom + this.pulso * 0.02;
      c.scale(z, z);
      c.translate(-W / 2, -H / 2);
      c.drawImage(this.canvas, 0, 0);
      c.restore();
      c.fillStyle = 'rgba(0,0,0,0.04)';
      c.fillRect(0, 0, W, H);
      c.strokeStyle = 'hsl(' + ((this.matiz + this.deriva) % 360) + ',90%,' + (55 + this.pulso * 20) + '%)';
      c.lineWidth = 2;
      c.beginPath();
      const r = Math.min(W, H) * 0.22;
      for (let i = 0; i < this.ondaI.length; i += 2) {
        const ang = (i / this.ondaI.length) * Math.PI * 2;
        const rr = r * (1 + this.ondaI[i] * 0.8);
        const x = W / 2 + Math.cos(ang) * rr;
        const y = H / 2 + Math.sin(ang) * rr;
        if (i) c.lineTo(x, y);
        else c.moveTo(x, y);
      }
      c.closePath();
      c.stroke();
    },

    interpolarPreset: function () {
      const p = this.presetActual;
      const o = this.presetObjetivo;
      for (const k of CLAVES_PRESET) p[k] += (o[k] - p[k]) * 0.02;
      return this.movimientoReducido ? VP.suavizarPreset(p, 0.35) : p;
    },

    /** Llena datosLinea con la onda en la forma del ajuste; devuelve cuántos puntos. */
    armarOnda: function (forma, t) {
      const d = this.datosLinea;
      const L = this.ondaI;
      const R = this.ondaD;
      const aspecto = this.canvas.width / this.canvas.height;
      const amp = 0.5 + (this.energia || 0) * 0.8;
      let n = 0;
      const brillo = 0.55 + this.pulso * 0.6;
      if (forma === 0) {
        // círculo que respira
        const N = 512;
        const r = 0.32 + this.pulso * 0.08;
        for (let i = 0; i <= N; i++) {
          const k = i % N;
          const a = (k / N) * Math.PI * 2 + t * 0.2;
          const rr = r + L[k * 2] * 0.35 * amp;
          d[n * 3] = (Math.cos(a) * rr) / aspecto;
          d[n * 3 + 1] = Math.sin(a) * rr;
          d[n * 3 + 2] = brillo;
          n++;
        }
      } else if (forma === 1) {
        // línea horizontal ondulante
        for (let i = 0; i < 1024; i += 2) {
          d[n * 3] = (i / 1023) * 2 - 1;
          d[n * 3 + 1] = L[i] * 0.8 * amp + Math.sin(t * 0.5) * 0.2;
          d[n * 3 + 2] = brillo;
          n++;
        }
      } else if (forma === 2) {
        // Lissajous estéreo
        for (let i = 0; i < 1024; i++) {
          d[n * 3] = ((L[i] - R[i]) * 1.2 * amp) / aspecto;
          d[n * 3 + 1] = (L[i] + R[i]) * 1.2 * amp;
          d[n * 3 + 2] = brillo;
          n++;
        }
      } else {
        // espiral con el espectro
        const N = 600;
        const binMax = Math.min(this.frec.length, 700);
        for (let i = 0; i < N; i++) {
          const a = (i / N) * Math.PI * 6 + t * 0.4;
          const v = this.frec[Math.floor((i / N) * binMax)] / 255;
          const rr = 0.05 + (i / N) * 0.6 + v * 0.12;
          d[n * 3] = (Math.cos(a) * rr) / aspecto;
          d[n * 3 + 1] = Math.sin(a) * rr;
          d[n * 3 + 2] = brillo * (0.4 + v);
          n++;
        }
      }
      return n;
    },
  };

  raiz.VisualMilkdrop = { metodos: metodos };
})(typeof globalThis !== 'undefined' ? globalThis : this);
