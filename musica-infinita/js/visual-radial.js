/*
 * Visualizaciones radiales: espectro circular y caleidoscopio de ondas.
 *
 * Solo navegador: se carga con <script> antes de visualizador.js, que enchufa estos métodos al
 * prototipo de Visualizador.
 */
(function (raiz) {
  'use strict';

  const VP = raiz.VisualPuro;

  const metodos = {
    /** Las barras del espectro (0..1, suavizadas) para n valores; las comparten los modos que las usan. */
    barrasSuaves: function (clave, n, fMin, fMax) {
      if (!this[clave] || this[clave].length !== n) {
        this[clave] = new Float32Array(n);
        this[clave + 'Crudo'] = new Float32Array(n);
      }
      VP.barrasEspectro(this.frec, this.motor.ctx.sampleRate, this.analizador.fftSize, n, fMin, fMax, this[clave + 'Crudo']);
      return VP.suavizarBarras(this[clave], this[clave + 'Crudo'], 0.45, 0.12);
    },

    dibujarCircular: function () {
      const c = this.c2d;
      const W = this.canvas.width;
      const H = this.canvas.height;
      const calma = this.movimientoReducido ? 0.3 : 1;
      c.globalCompositeOperation = 'destination-out';
      c.fillStyle = 'rgba(0,0,0,0.28)';
      c.fillRect(0, 0, W, H);
      this.giroNuevo += (0.003 + (this.energia || 0) * 0.012) * calma;
      const m = Math.min(W, H);
      const R0 = m * (0.2 + this.pulso * 0.02);
      const mitad = 48; // la mitad del círculo; la otra es su espejo, para que quede simétrico
      const v = this.barrasSuaves('barrasCirc', mitad, 30, 16000);
      c.globalCompositeOperation = 'lighter';
      c.lineCap = 'round';
      c.lineWidth = Math.max(2, m / 150);
      for (let i = 0; i < mitad; i++) {
        const largo = m * (0.015 + v[i] * 0.26);
        const hue = (this.matiz + this.deriva * 0.5 + (i / mitad) * 140) % 360;
        c.strokeStyle = 'hsla(' + hue.toFixed(1) + ',90%,' + (48 + v[i] * 22).toFixed(1) + '%,' + (0.5 + v[i] * 0.45).toFixed(2) + ')';
        for (const lado of [1, -1]) {
          const a = this.giroNuevo - Math.PI / 2 + lado * ((i + 0.5) / mitad) * Math.PI;
          c.beginPath();
          c.moveTo(W / 2 + Math.cos(a) * R0, H / 2 + Math.sin(a) * R0);
          c.lineTo(W / 2 + Math.cos(a) * (R0 + largo), H / 2 + Math.sin(a) * (R0 + largo));
          c.stroke();
        }
      }
      // la onda, en un anillo por dentro
      const gan = VP.gananciaAuto(this.ondaI, this.ondaD);
      c.strokeStyle = 'hsla(' + ((this.matiz + 180) % 360).toFixed(1) + ',80%,70%,0.6)';
      c.lineWidth = Math.max(1.2, m / 500);
      c.beginPath();
      const puntos = 180;
      for (let k = 0; k <= puntos; k++) {
        const a = (k / puntos) * Math.PI * 2 - this.giroNuevo;
        const o = this.ondaI[Math.floor((k / puntos) * (this.ondaI.length - 1))] * gan;
        const r = R0 * (0.72 + o * 0.22);
        if (k) c.lineTo(W / 2 + Math.cos(a) * r, H / 2 + Math.sin(a) * r);
        else c.moveTo(W / 2 + Math.cos(a) * r, H / 2 + Math.sin(a) * r);
      }
      c.stroke();
      c.globalCompositeOperation = 'source-over';
    },

    dibujarKaleidoscopio: function () {
      const c = this.c2d;
      const W = this.canvas.width;
      const H = this.canvas.height;
      const calma = this.movimientoReducido ? 0.3 : 1;
      c.globalCompositeOperation = 'destination-out';
      c.fillStyle = 'rgba(0,0,0,0.2)';
      c.fillRect(0, 0, W, H);
      this.giroNuevo += (0.004 + (this.energia || 0) * 0.014) * calma;
      const gan = VP.gananciaAuto(this.ondaI, this.ondaD);
      const m = Math.min(W, H);
      const R = m * 0.46;
      const gajos = 8;
      const v = this.barrasSuaves('barrasKal', 24, 40, 14000);
      c.globalCompositeOperation = 'lighter';
      c.lineWidth = Math.max(1.2, m / 450);
      c.lineJoin = 'round';
      const puntos = 96;
      for (let g = 0; g < gajos; g++) {
        c.save();
        c.translate(W / 2, H / 2);
        c.rotate(this.giroNuevo + (g * Math.PI * 2) / gajos);
        if (g % 2) c.scale(1, -1); // los gajos vecinos son espejo uno del otro
        // la onda, enrollada: el tiempo es la distancia al centro y la señal, el ángulo
        c.strokeStyle = 'hsla(' + ((this.matiz + this.deriva + g * 6) % 360).toFixed(1) + ',90%,62%,0.42)';
        c.beginPath();
        for (let k = 0; k < puntos; k++) {
          const t = k / (puntos - 1);
          const o = this.ondaI[Math.floor(t * (this.ondaI.length - 1))] * gan;
          const r = R * (0.08 + 0.92 * t);
          const a = o * 0.9 + t * 0.7;
          const x = Math.cos(a) * r;
          const y = Math.sin(a) * r;
          if (k) c.lineTo(x, y);
          else c.moveTo(x, y);
        }
        c.stroke();
        // los pétalos: una burbuja por banda, a lo largo del gajo
        for (let k = 0; k < v.length; k++) {
          const t = (k + 0.5) / v.length;
          const r = R * (0.08 + 0.92 * t);
          const rad = Math.max(0.8, m * (0.002 + v[k] * 0.011));
          c.fillStyle = 'hsla(' + ((this.matiz + 60 + t * 120) % 360).toFixed(1) + ',90%,66%,' + (0.08 + v[k] * 0.22).toFixed(2) + ')';
          c.beginPath();
          c.arc(Math.cos(t * 0.7 + 0.35) * r, Math.sin(t * 0.7 + 0.35) * r * 0.9, rad, 0, Math.PI * 2);
          c.fill();
        }
        c.restore();
      }
      c.globalCompositeOperation = 'source-over';
    },
  };

  raiz.VisualRadial = { metodos: metodos };
})(typeof globalThis !== 'undefined' ? globalThis : this);
