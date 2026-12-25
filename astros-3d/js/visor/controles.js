/*
 * Los controles de la barra: girar o pausar, la velocidad, el idioma de los nombres y reiniciar la vista. Cada cambio se
 * recuerda en este navegador. Solo navegador (AstrosVisor.controles).
 */
(function (raiz) {
  'use strict';

  const AJUSTES = raiz.AstrosAjustes;
  const CAMARA = raiz.AstrosCamara;
  const NOMBRES = raiz.AstrosNombres;

  // `elementos` son los del DOM; `alCambiarIdioma()` reescribe los nombres y `pedirDibujo()` redibuja el lienzo.
  function conectarControles(elementos, estado, opciones) {
    const { girar, velocidad, textoVelocidad, idioma, reiniciar } = elementos;
    const { datosNombres, guardado, alCambiarIdioma, pedirDibujo } = opciones;

    function actualizarGiro() {
      girar.setAttribute('aria-pressed', String(estado.girando));
      girar.textContent = estado.girando ? 'Pausar giro' : 'Girar';
      velocidad.value = String(estado.velocidad);
      textoVelocidad.textContent = 'una vuelta cada ' + AJUSTES.segundosPorVuelta(estado.velocidad) + ' s';
    }

    girar.addEventListener('click', function () {
      estado.girando = !estado.girando;
      actualizarGiro();
      guardado.guardar(estado);
    });
    velocidad.addEventListener('input', function () {
      estado.velocidad = AJUSTES.limitarVelocidad(velocidad.value);
      actualizarGiro();
      guardado.guardar(estado);
    });
    idioma.addEventListener('change', function () {
      estado.idioma = NOMBRES.idiomaValido(idioma.value, datosNombres);
      alCambiarIdioma();
      guardado.guardar(estado);
    });
    reiniciar.addEventListener('click', function () {
      raiz.AstrosVisor.entrada.aplicarVista(estado, CAMARA.aplicarAccion(estado, { reiniciar: true }));
      pedirDibujo();
    });

    raiz.AstrosVisor.ficha.llenarIdiomas(idioma, datosNombres.idiomas);
    idioma.value = estado.idioma;
    velocidad.min = String(AJUSTES.VELOCIDAD_MINIMA);
    velocidad.max = String(AJUSTES.VELOCIDAD_MAXIMA);
    actualizarGiro();
  }

  raiz.AstrosVisor.controles = { conectarControles: conectarControles };
})(globalThis);
