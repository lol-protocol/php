/*
 * El bucle de animación: avanza el giro y dibuja solo cuando algo cambió. Solo navegador (AstrosVisor.bucle).
 */
(function (raiz) {
  'use strict';

  // `estado` es el del visor; `entrada.hayPunteros()` detiene el giro mientras se arrastra; `dibujante.dibujar()` pinta.
  function arrancarBucle(canvas, estado, entrada, dibujante) {
    let ultimoTiempo = 0;

    function bucle(ahora) {
      if (!ultimoTiempo) ultimoTiempo = ahora;
      const dt = Math.min((ahora - ultimoTiempo) / 1000, 0.1);
      ultimoTiempo = ahora;
      const girando = estado.girando && !entrada.hayPunteros();
      if (girando) estado.giro += dt * estado.velocidad;
      // Generar un astro nuevo bloquea la página unas décimas de segundo: se deja pasar un cuadro para que se vean antes su
      // ficha y su botón marcado.
      if (estado.esperaPintar) {
        estado.esperaPintar = false;
        requestAnimationFrame(bucle);
        return;
      }
      // Dibujar a 60 cuadros por segundo una imagen quieta gasta batería sin mostrar nada nuevo.
      if (girando || estado.sucio) {
        estado.sucio = false;
        dibujante.dibujar();
        canvas.removeAttribute('aria-busy');
      }
      requestAnimationFrame(bucle);
    }

    requestAnimationFrame(bucle);
  }

  raiz.AstrosVisor.bucle = { arrancarBucle: arrancarBucle };
})(globalThis);
