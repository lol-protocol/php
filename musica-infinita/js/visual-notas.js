/*
 * Visualizaciones que siguen las notas: lluvia de notas y partículas.
 *
 * Solo navegador: se carga con <script> antes de visualizador.js, que enchufa estos métodos al
 * prototipo de Visualizador.
 */
(function (raiz) {
  'use strict';

  const { CANAL_BATERIA } = raiz.Comun;
  const VP = raiz.VisualPuro;

  const COLOR_VOZ = { melodia: [255, 214, 92], acordes: [120, 170, 255], bajo: [255, 96, 140], arpegio: [120, 255, 200], contra: [200, 140, 255], bateria: [200, 200, 200], midi: [255, 180, 120] };
  const MATIZ_VOZ = { melodia: 45, acordes: 220, bajo: 345, arpegio: 160, contra: 270, bateria: 0, midi: 25 };

  // Las partículas de las notas. Estas funciones sacan el azar en el mismo orden que antes: cambiarlo
  // no rompe nada, pero la misma nota deja de chispear igual.

  /** La batería revienta desde el suelo: un abanico hacia arriba. */
  function emitirDeBateria(s, x, H, matiz, fuerza, calma, az) {
    for (let k = 0; k < (6 + fuerza * 8) * calma; k++) {
      const a = Math.PI + az() * Math.PI;
      const v = 120 + az() * 380 * fuerza;
      VP.emitir(s, { x: x, y: H, vx: Math.cos(a) * v * calma, vy: Math.sin(a) * v * calma, vida: 0.5 + az() * 0.6, tam: 2 + az() * 3, matiz: matiz });
    }
  }

  /** La melodía chispea arriba y el bajo sube lento y grande. */
  function emitirDeVoz(s, n, x, H, matiz, fuerza, calma, az) {
    const cuantas = Math.max(1, Math.round((n.voz === 'bajo' ? 4 : 3 + Math.round(fuerza * 5)) * calma));
    const y = H - H * 0.15 - VP.xDeNota(n.nota) * H * 0.55;
    for (let k = 0; k < cuantas; k++) {
      VP.emitir(s, {
        x: x + (az() - 0.5) * 16,
        y: y,
        vx: (az() - 0.5) * 60,
        vy: -(n.voz === 'bajo' ? 50 : 110 + az() * 160) * (0.5 + fuerza) * calma,
        vida: (n.voz === 'bajo' ? 2.4 : 1 + Math.min(1.8, n.dur)) * (0.6 + az() * 0.6),
        tam: (n.voz === 'bajo' ? 9 : 2.5 + fuerza * 4) * (0.7 + az() * 0.6),
        matiz: matiz,
      });
    }
  }

  /** Cada nota que llega a su hora suelta sus partículas (una nota vieja, de una pestaña dormida, no). */
  function emitirDeNotas(yo, s, ahora, W, H, calma) {
    const az = Math.random;
    for (const n of yo.notas) {
      if (n.emitida || n.t > ahora) continue;
      n.emitida = true;
      if (ahora - n.t > 0.5) continue;
      const x = VP.xDeNota(n.nota) * W;
      const fuerza = n.vel / 127;
      const base = MATIZ_VOZ[n.voz] == null ? MATIZ_VOZ.midi : MATIZ_VOZ[n.voz];
      const matiz = (base * 0.5 + yo.matiz * 0.5 + 360) % 360;
      if (n.canal === CANAL_BATERIA) emitirDeBateria(s, x, H, matiz, fuerza, calma, az);
      else emitirDeVoz(s, n, x, H, matiz, fuerza, calma, az);
    }
  }

  /** El golpe de bombo: un anillo de partículas desde el centro. */
  function emitirAnillo(s, W, H, matiz) {
    for (let k = 0; k < 28; k++) {
      const a = (k / 28) * Math.PI * 2;
      VP.emitir(s, { x: W / 2, y: H / 2, vx: Math.cos(a) * 260, vy: Math.sin(a) * 260, vida: 0.9, tam: 3, matiz: matiz });
    }
  }

  /** Dibuja cada partícula viva como un halo que se apaga hacia afuera, sumando luz. */
  function dibujarHalos(c, s, escala) {
    c.globalCompositeOperation = 'lighter';
    for (let i = 0; i < s.max; i++) {
      if (s.vida[i] <= 0) continue;
      const v = VP.vidaRelativa(s, i);
      const r = Math.max(1, s.tam[i] * (0.4 + v) * escala);
      const g = c.createRadialGradient(s.x[i], s.y[i], 0, s.x[i], s.y[i], r * 3);
      g.addColorStop(0, 'hsla(' + s.matiz[i] + ',90%,70%,' + (0.9 * v).toFixed(3) + ')');
      g.addColorStop(1, 'hsla(' + s.matiz[i] + ',90%,50%,0)');
      c.fillStyle = g;
      c.beginPath();
      c.arc(s.x[i], s.y[i], r * 3, 0, Math.PI * 2);
      c.fill();
    }
    c.globalCompositeOperation = 'source-over';
  }

  const metodos = {
    dibujarNotas: function () {
      const { c, W, H } = this.lienzo();
      const ahora = this.motor.ctx.currentTime;
      c.fillStyle = 'rgba(4,4,12,0.28)';
      c.fillRect(0, 0, W, H);
      // línea de "ahora" a un 78 % del ancho: a la derecha viene lo que va a sonar
      const xAhora = W * 0.78;
      c.strokeStyle = 'rgba(255,255,255,0.25)';
      c.beginPath();
      c.moveTo(xAhora, 0);
      c.lineTo(xAhora, H);
      c.stroke();
      let vivas = 0;
      for (const n of this.notas) {
        const r = VP.rectNota(n, ahora, W, H);
        if (!r) continue;
        vivas++;
        const col = COLOR_VOZ[n.voz] || COLOR_VOZ.midi;
        c.fillStyle = 'rgba(' + col[0] + ',' + col[1] + ',' + col[2] + ',' + r.alfa + ')';
        if (r.sonando) {
          c.shadowColor = 'rgb(' + col.join(',') + ')';
          c.shadowBlur = 18;
        }
        c.fillRect(r.x0, r.y - r.h / 2, r.x1 - r.x0, r.h);
        c.shadowBlur = 0;
        if (r.sonando && n.voz === 'melodia') {
          // chispa en la línea de ahora
          const rr = 4 + (n.vel / 127) * 10 * (1 + this.pulso);
          c.beginPath();
          c.arc(xAhora, r.y, rr, 0, Math.PI * 2);
          c.fill();
        }
      }
      if (!vivas && this.notas.length > 1000) this.notas = [];
    },

    dibujarParticulas: function () {
      const { c, W, H } = this.lienzo();
      const ahora = this.motor.ctx.currentTime;
      const dt = this.pasoDeTiempo();
      const s = this.particulas;
      const calma = this.movimientoReducido ? 0.4 : 1; // menos partículas y más lentas
      emitirDeNotas(this, s, ahora, W, H, calma);
      if (this.pulso > 0.9) emitirAnillo(s, W, H, (this.matiz + this.deriva) % 360);
      VP.pasoParticulas(s, dt, { gravedad: -25, arrastre: 0.45, ancho: W, alto: H });

      // la estela se desvanece hacia transparente (con un fondo oscuro encima se quedaban restos
      // por el redondeo a 8 bits); la página pone el fondo
      this.desvanecer(0.2);
      dibujarHalos(c, s, W / 1280);
      if (this.notas.length > 1000) this.notas.splice(0, 500);
    },
  };

  raiz.VisualNotas = { metodos: metodos };
})(typeof globalThis !== 'undefined' ? globalThis : this);
