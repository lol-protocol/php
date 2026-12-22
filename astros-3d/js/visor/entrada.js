/*
 * Gestos y teclado sobre el lienzo. Un dedo o el ratón giran la vista; dos dedos la acercan o alejan (pellizco);
 * la rueda acerca y aleja; y con el lienzo enfocado, el teclado hace lo mismo (flechas, + y -, Inicio). Todos pasan
 * por js/nucleo/camara.js, así que comparten límites. Solo navegador (AstrosVisor.entrada).
 */
(function (raiz) {
  'use strict';

  const CAMARA = raiz.AstrosCamara;

  // Cambia la cámara del `estado` (yaw, pitch, distancia) y pide un dibujo con `pedirDibujo()`.
  // Devuelve `hayPunteros()`: mientras haya un dedo o el ratón apretado, el astro no gira solo.
  function conectarEntrada(canvas, estado, pedirDibujo) {
    const punteros = new Map();   // id del puntero -> { x, y }
    let pellizco = null;          // { separacion, distancia } cuando empezó el pellizco

    function separacionEntrePunteros() {
      const dos = Array.from(punteros.values());
      return Math.hypot(dos[0].x - dos[1].x, dos[0].y - dos[1].y);
    }

    // Con dos punteros empieza un pellizco desde la distancia actual; con uno o con tres, no hay pellizco.
    function empezarPellizco() {
      pellizco = punteros.size === 2 ? { separacion: separacionEntrePunteros(), distancia: estado.distancia } : null;
    }

    canvas.addEventListener('pointerdown', function (e) {
      // El botón derecho abre el menú del navegador, que puede quedarse con el «pointerup»: el puntero quedaría
      // apretado para siempre y la vista seguiría al ratón sin ningún botón pulsado.
      if (e.button !== 0) return;
      punteros.set(e.pointerId, { x: e.clientX, y: e.clientY });
      canvas.setPointerCapture(e.pointerId);
      empezarPellizco();
    });
    canvas.addEventListener('pointermove', function (e) {
      const p = punteros.get(e.pointerId);
      if (!p) return;
      if (punteros.size === 1) {
        // Solo con un puntero se gira. Antes, con dos dedos el segundo pisaba la posición del primero y la vista saltaba.
        const v = CAMARA.girarPorArrastre(estado, e.clientX - p.x, e.clientY - p.y);
        estado.yaw = v.yaw;
        estado.pitch = v.pitch;
      }
      p.x = e.clientX;
      p.y = e.clientY;
      if (punteros.size === 2 && pellizco) {
        estado.distancia = CAMARA.distanciaPorPellizco(pellizco.distancia, pellizco.separacion, separacionEntrePunteros());
      }
      pedirDibujo();
    });
    function soltar(e) {
      punteros.delete(e.pointerId);
      empezarPellizco();   // si de tres dedos quedan dos, siguen acercando; si queda uno, gira desde donde está
      pedirDibujo();
    }
    canvas.addEventListener('pointerup', soltar);
    canvas.addEventListener('pointercancel', soltar);
    canvas.addEventListener('wheel', function (e) {
      e.preventDefault();
      estado.distancia = CAMARA.distanciaPorRueda(estado.distancia, e.deltaY, e.deltaMode);
      pedirDibujo();
    }, { passive: false });
    canvas.addEventListener('keydown', function (e) {
      if (e.ctrlKey || e.altKey || e.metaKey) return;   // Ctrl y + es el zoom del navegador: no se toca
      const accion = CAMARA.accionDeTecla(e.key);
      if (!accion) return;
      e.preventDefault();
      aplicarVista(estado, CAMARA.aplicarAccion(estado, accion));
      pedirDibujo();
    });

    return { hayPunteros: function () { return punteros.size > 0; } };
  }

  function aplicarVista(estado, v) {
    estado.yaw = v.yaw;
    estado.pitch = v.pitch;
    estado.distancia = v.distancia;
  }

  raiz.AstrosVisor.entrada = { conectarEntrada: conectarEntrada, aplicarVista: aplicarVista };
})(globalThis);
