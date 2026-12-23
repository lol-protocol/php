/*
 * Visualizaciones de analizador: espectro clásico, osciloscopio y cascada.
 *
 * Solo navegador: se carga con <script> antes de visualizador.js, que enchufa estos métodos al
 * prototipo de Visualizador.
 */
(function (raiz) {
  'use strict';

  const { acotar } = raiz.Utilidades;
  const VP = raiz.VisualPuro;

  const metodos = {
    dibujarEspectro: function () {
      const c = this.c2d;
      const W = this.canvas.width;
      const H = this.canvas.height;
      c.fillStyle = '#05070a';
      c.fillRect(0, 0, W, H);
      const ancho = Math.max(8, Math.round(W / 64));
      const n = Math.floor(W / ancho);
      if (!this.barras || this.barras.n !== n) this.barras = VP.crearBarras(n);
      const valores = VP.barrasEspectro(this.frec, this.motor.ctx.sampleRate, this.analizador.fftSize, n, 30, 18000, this.valoresBarras && this.valoresBarras.length === n ? this.valoresBarras : (this.valoresBarras = new Float32Array(n)));
      VP.actualizarBarras(this.barras, valores, H);
      const grad = c.createLinearGradient(0, H, 0, 0);
      grad.addColorStop(0, '#0f9b3a');
      grad.addColorStop(0.55, '#c8e02a');
      grad.addColorStop(0.8, '#ffb300');
      grad.addColorStop(1, '#ff3020');
      const segmento = Math.max(3, Math.round(H / 60));
      for (let i = 0; i < n; i++) {
        const h = this.barras.alturas[i] * H * 0.92;
        const x = i * ancho;
        c.fillStyle = grad;
        // barras en segmentos, como un vúmetro de LED
        for (let y = 0; y < h; y += segmento) {
          c.fillRect(x + 1, H - y - segmento + 1, ancho - 2, segmento - 1);
        }
        c.fillStyle = '#e8f0ff';
        c.fillRect(x + 1, H - this.barras.picos[i] - 3, ancho - 2, 2);
      }
      this.dibujarOndaSobre(c, W, H * 0.12, H * 0.08, 'rgba(160,255,190,0.55)');
    },

    dibujarOndaSobre: function (c, W, y0, alto, color) {
      c.strokeStyle = color;
      c.lineWidth = Math.max(1, W / 900);
      c.beginPath();
      const d = this.ondaI;
      for (let i = 0; i < d.length; i++) {
        const x = (i / (d.length - 1)) * W;
        const y = y0 + d[i] * alto;
        if (i) c.lineTo(x, y);
        else c.moveTo(x, y);
      }
      c.stroke();
    },

    dibujarOsciloscopio: function () {
      const c = this.c2d;
      const W = this.canvas.width;
      const H = this.canvas.height;
      c.fillStyle = 'rgba(2,6,4,0.35)';
      c.fillRect(0, 0, W, H);
      c.lineWidth = Math.max(1.5, W / 500);
      c.shadowBlur = 12;
      const colores = ['#4dff9a', '#5ac8ff'];
      [this.ondaI, this.ondaD].forEach(function (d, k) {
        c.strokeStyle = colores[k];
        c.shadowColor = colores[k];
        c.beginPath();
        // se busca un cruce por cero para que la onda no tiemble
        let ini = 0;
        for (let i = 1; i < d.length / 2; i++) {
          if (d[i - 1] < 0 && d[i] >= 0) {
            ini = i;
            break;
          }
        }
        const n = d.length / 2;
        for (let i = 0; i < n; i++) {
          const x = (i / (n - 1)) * W;
          const y = H * (k ? 0.68 : 0.32) + d[ini + i] * H * 0.3;
          if (i) c.lineTo(x, y);
          else c.moveTo(x, y);
        }
        c.stroke();
      });
      c.shadowBlur = 0;
      // Lissajous pequeño en la esquina
      const r = Math.min(W, H) * 0.12;
      const cx = W - r * 1.3;
      const cy = r * 1.3;
      c.strokeStyle = 'rgba(255,220,120,0.7)';
      c.lineWidth = 1;
      c.beginPath();
      for (let i = 0; i < this.ondaI.length; i += 2) {
        const x = cx + (this.ondaI[i] - this.ondaD[i]) * r * 1.4;
        const y = cy - (this.ondaI[i] + this.ondaD[i]) * r * 1.4;
        if (i) c.lineTo(x, y);
        else c.moveTo(x, y);
      }
      c.stroke();
    },

    dibujarCascada: function () {
      const c = this.c2d;
      const W = this.canvas.width;
      const H = this.canvas.height;
      const ya = performance.now();
      const dt = Math.min(0.1, (ya - this.ultimoCuadro) / 1000);
      this.ultimoCuadro = ya;
      const calma = this.movimientoReducido ? 0.5 : 1;
      if (this.limpiarCascada !== this.canvas) {
        c.globalCompositeOperation = 'source-over';
        c.fillStyle = '#04060b';
        c.fillRect(0, 0, W, H);
        this.limpiarCascada = this.canvas;
      }
      // el tiempo avanza hacia la izquierda: unos 16 s de ancho de pantalla
      this.restoCascada += (W / 16) * dt * calma;
      const paso = Math.floor(this.restoCascada);
      if (paso < 1) return;
      this.restoCascada -= paso;
      c.drawImage(this.canvas, -paso, 0);
      const filas = acotar(Math.floor(H / 4), 32, 160);
      const v = VP.barrasEspectro(this.frec, this.motor.ctx.sampleRate, this.analizador.fftSize, filas, 30, 16000, this.filasCascada && this.filasCascada.length === filas ? this.filasCascada : (this.filasCascada = new Float32Array(filas)));
      const alto = H / filas;
      for (let i = 0; i < filas; i++) {
        const col = VP.colorCascada(v[i], this.matiz);
        c.fillStyle = 'hsl(' + col.h.toFixed(1) + ',' + col.s + '%,' + col.l + '%)';
        c.fillRect(W - paso, H - (i + 1) * alto, paso + 1, Math.ceil(alto) + 1);
      }
    },
  };

  raiz.VisualAnalizador = { metodos: metodos };
})(typeof globalThis !== 'undefined' ? globalThis : this);
