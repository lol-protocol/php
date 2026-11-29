/*
 * Cámara del visor: la vista inicial, los límites y cómo cada gesto (arrastrar, rueda, pellizco, teclado)
 * la mueve. Funciones puras (sin DOM): corren en el navegador y en Node, y se prueban en pruebas/camara.test.js.
 *
 * Todos los gestos pasan por los mismos límites, así que ninguno puede dejar la vista en un estado que otro
 * no permitiría. Los ángulos van en radianes; la distancia, en radios del astro.
 */
(function (raiz) {
  'use strict';

  const VISTA_INICIAL = { yaw: 0.5, pitch: 0.25, distancia: 3.4 };
  const DISTANCIA_MINIMA = 1.6;
  const DISTANCIA_MAXIMA = 12;
  const PITCH_MAXIMO = 1.45;        // un poco menos de 90°: sin dar la vuelta por los polos
  const SENSIBILIDAD_ARRASTRE = 0.008;   // radianes por píxel
  const SENSIBILIDAD_RUEDA = 0.0015;
  const PASO_ANGULO = 0.12;         // una pulsación de flecha
  const PASO_ZOOM = 1.12;           // una pulsación de + o -

  function limitar(x, minimo, maximo) {
    return Math.min(maximo, Math.max(minimo, x));
  }

  function limitarDistancia(d) {
    return Number.isFinite(d) ? limitar(d, DISTANCIA_MINIMA, DISTANCIA_MAXIMA) : VISTA_INICIAL.distancia;
  }

  function limitarPitch(p) {
    return Number.isFinite(p) ? limitar(p, -PITCH_MAXIMO, PITCH_MAXIMO) : VISTA_INICIAL.pitch;
  }

  // Arrastrar a la derecha o hacia abajo gira la vista en ese sentido.
  function girarPorArrastre(vista, dx, dy) {
    return {
      yaw: vista.yaw + dx * SENSIBILIDAD_ARRASTRE,
      pitch: limitarPitch(vista.pitch + dy * SENSIBILIDAD_ARRASTRE),
      distancia: vista.distancia
    };
  }

  // La rueda llega en píxeles, en líneas (Firefox con ratón) o en páginas: se lleva todo a píxeles. Sin esto,
  // en Firefox una vuelta de rueda daba ±3 y el zoom casi no se movía. Un salto enorme se recorta.
  function pixelesDeRueda(deltaY, deltaMode) {
    const px = deltaMode === 1 ? deltaY * 16 : deltaMode === 2 ? deltaY * 400 : deltaY;
    return limitar(Number.isFinite(px) ? px : 0, -240, 240);
  }

  // deltaY positivo (rueda hacia ti) aleja; negativo acerca.
  function distanciaPorRueda(distancia, deltaY, deltaMode) {
    return limitarDistancia(distancia * Math.exp(pixelesDeRueda(deltaY, deltaMode) * SENSIBILIDAD_RUEDA));
  }

  // Pellizco con dos dedos: si se separan (separación actual mayor que la inicial), se acerca.
  function distanciaPorPellizco(distanciaInicial, separacionInicial, separacionActual) {
    if (!(separacionInicial > 0) || !(separacionActual > 0)) return limitarDistancia(distanciaInicial);
    return limitarDistancia(distanciaInicial * (separacionInicial / separacionActual));
  }

  // Qué hace cada tecla. Devuelve null si la tecla no es de la vista (para no tragarse Tab, etc.).
  function accionDeTecla(tecla) {
    switch (tecla) {
      case 'ArrowLeft': return { dYaw: -PASO_ANGULO };
      case 'ArrowRight': return { dYaw: PASO_ANGULO };
      case 'ArrowUp': return { dPitch: -PASO_ANGULO };
      case 'ArrowDown': return { dPitch: PASO_ANGULO };
      case '+': case '=': return { factorZoom: 1 / PASO_ZOOM };
      case '-': case '_': return { factorZoom: PASO_ZOOM };
      case 'Home': case '0': return { reiniciar: true };
      default: return null;
    }
  }

  function aplicarAccion(vista, accion) {
    if (accion.reiniciar) return Object.assign({}, VISTA_INICIAL);
    return {
      yaw: vista.yaw + (accion.dYaw || 0),
      pitch: limitarPitch(vista.pitch + (accion.dPitch || 0)),
      distancia: limitarDistancia(vista.distancia * (accion.factorZoom || 1))
    };
  }

  const API = {
    VISTA_INICIAL: VISTA_INICIAL,
    DISTANCIA_MINIMA: DISTANCIA_MINIMA,
    DISTANCIA_MAXIMA: DISTANCIA_MAXIMA,
    PITCH_MAXIMO: PITCH_MAXIMO,
    limitarDistancia: limitarDistancia,
    limitarPitch: limitarPitch,
    girarPorArrastre: girarPorArrastre,
    pixelesDeRueda: pixelesDeRueda,
    distanciaPorRueda: distanciaPorRueda,
    distanciaPorPellizco: distanciaPorPellizco,
    accionDeTecla: accionDeTecla,
    aplicarAccion: aplicarAccion
  };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    raiz.AstrosCamara = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
