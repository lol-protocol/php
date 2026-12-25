/*
 * El contexto WebGL2 del lienzo: pedirlo, avisar si no hay y recuperarlo si el navegador lo pierde. Solo navegador
 * (AstrosVisor.contexto). El estado que comparte es { gl, perdido }: `gl` queda en null sin WebGL2.
 */
(function (raiz) {
  'use strict';

  function crearContexto(canvas, aviso) {
    const contexto = { gl: null, perdido: false };

    function avisar(texto) {
      aviso.hidden = false;
      aviso.textContent = texto;
    }

    // Sin WebGL2 no hay nada que dibujar: se dice por qué y se quita el lienzo. La lista y la ficha siguen funcionando.
    function quedarSinLienzo(motivo) {
      contexto.gl = null;
      canvas.hidden = true;
      avisar(motivo);
    }

    try {
      contexto.gl = canvas.getContext('webgl2', { antialias: true, alpha: false });
    } catch {
      contexto.gl = null;
    }
    if (!contexto.gl) {
      quedarSinLienzo('Este navegador no tiene WebGL2, así que no se pueden dibujar los astros. La ficha de cada uno sigue disponible.');
    }

    // Si el navegador pierde el contexto WebGL (poca memoria, cambio de tarjeta gráfica), el visor lo recupera solo.
    // Sin preventDefault en "lost", el navegador no intenta restaurarlo y el visor se queda congelado.
    // `alRestaurar()` vuelve a crear lo que vivía en el contexto anterior.
    function vigilarPerdida(alRestaurar) {
      canvas.addEventListener('webglcontextlost', function (e) {
        e.preventDefault();
        contexto.perdido = true;
        avisar('Se perdió el contexto gráfico. Se intentará recuperar solo.');
      });
      canvas.addEventListener('webglcontextrestored', function () {
        try {
          alRestaurar();
          aviso.hidden = true;
        } catch (err) {
          avisar('No se pudo recuperar WebGL: ' + err.message);
        }
      });
    }

    return { contexto: contexto, quedarSinLienzo: quedarSinLienzo, vigilarPerdida: vigilarPerdida };
  }

  raiz.AstrosVisor.contexto = { crearContexto: crearContexto };
})(globalThis);
