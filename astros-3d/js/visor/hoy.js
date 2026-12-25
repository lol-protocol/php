/*
 * Dónde se ve ahora un astro desde la Tierra, según efemerides/: signo, grado, si retrocede y, para la Luna, su fase. Es la
 * línea de la ficha; la fecha es la del reloj del navegador y no sale de él. AstrosVisor.hoy en el navegador (<script>, con
 * el núcleo de efemerides/ ya cargado) o require en Node, donde quien llama pasa el núcleo.
 */
(function (raiz) {
  'use strict';

  // La Tierra no está: las posiciones se ven desde ella.
  const DIA_JULIANO_DE_1970 = 2440587.5;
  const diaJulianoDe = fecha => fecha.getTime() / 86400000 + DIA_JULIANO_DE_1970;

  // Con un decimal y hacia abajo: 29,97° de un signo no se escribe «30,0°», que ya sería el siguiente.
  const gradoTexto = grado => String(Math.floor(grado * 10) / 10).replace('.', ',') + '°';

  /**
   * El texto de la ficha para el astro `id` en el día juliano `jd`, o null si efemerides/ no lo calcula. `efemerides` es
   * { posiciones, movimientos, textos }: las dos funciones del núcleo y los nombres de la página de efemerides/.
   */
  function lineaDeHoy(id, jd, efemerides) {
    const textos = efemerides.textos;
    if (!Object.prototype.hasOwnProperty.call(textos.ASTROS, id)) return null;
    const cielo = efemerides.posiciones(jd, 'tropical');
    const astro = cielo.cuerpos[id];
    const signo = s => textos.SIGNOS[s].replace(/^\S+ /, '');
    let linea = 'Ahora, visto desde la Tierra: ' + gradoTexto(astro.grado) + ' de ' + signo(astro.signo);
    const movimiento = textos.MOVIMIENTOS[efemerides.movimientos(jd)[id].estado];
    if (movimiento) linea += ', ' + movimiento;
    if (id === 'luna') linea += ' (' + textos.FASES[cielo.luna.fase] + ')';
    linea += '. Zodiaco tropical';
    if (astro.dudoso) linea += '; muy cerca del límite con ' + signo(astro.signo_vecino);
    return linea + '.';
  }

  // En el navegador, con el núcleo de efemerides/ y sus textos; null si esa carpeta no está publicada al lado.
  function lineaDeAhora(id) {
    const n = raiz.EfemeridesNucleo;
    const textos = raiz.EfemeridesPaginaModulos && raiz.EfemeridesPaginaModulos.textos;
    if (!n || !n.posiciones || !n.movimiento || !textos) return null;
    return lineaDeHoy(id, diaJulianoDe(new Date()), { posiciones: n.posiciones.posiciones, movimientos: n.movimiento.movimientos, textos: textos });
  }

  const API = { diaJulianoDe: diaJulianoDe, lineaDeHoy: lineaDeHoy, lineaDeAhora: lineaDeAhora };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    (raiz.AstrosVisor = raiz.AstrosVisor || {}).hoy = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
