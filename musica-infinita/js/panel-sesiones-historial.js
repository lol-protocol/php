/*
 * El historial del panel: cada corrida, volver a oírla o guardarla como favorita.
 *
 * Solo navegador. Parte del panel de sesiones (ver panel-sesiones.js): se carga antes de él.
 */
(function (raiz) {
  'use strict';

  const S = raiz.Sesiones;

  const { fecha, duracion, boton, fila, celda } = raiz.PanelSesionesAyudas;

  function montar(espacio) {
    const { $, datos, guardar, tocarConfiguracion } = espacio;

    function pintarHistorial() {
      const ul = $('lista-hist');
      ul.textContent = '';
      $('s-n-hist').textContent = datos.historial.length ? '(' + datos.historial.length + ')' : '';
      for (const h of datos.historial.slice().reverse()) {
        const li = fila();
        const resumen = (h.limpia ? '' : '≈ ') + 'semilla ' + h.semilla;
        const detalle = h.estilos.join(', ') + (h.estilos.length ? ' · ' : '') + h.secciones + (h.secciones === 1 ? ' sección' : ' secciones') + ' · ' + duracion(S.duracionCorrida(h)) + ' · ' + fecha(h.desde);
        li.append(
          boton('▶', 'Volver a oírla desde el principio', function () { tocarConfiguracion(h, 'semilla ' + h.semilla); }),
          celda('nombre', resumen, h.citas.length ? 'Citó: ' + h.citas.join(', ') : ''),
          celda('meta', detalle),
          boton('☆', 'Guardar como favorito', function () { espacio.guardarFavorito(h, 'Semilla ' + h.semilla); })
        );
        ul.append(li);
      }
    }

    $('hist-borrar').addEventListener('click', function () {
      if (datos.historial.length && !raiz.confirm('¿Borrar el historial?')) return;
      datos.historial = [];
      guardar();
      pintarHistorial();
    });

    Object.assign(espacio, { pintarHistorial: pintarHistorial });
  }

  raiz.PanelSesionesHistorial = { montar: montar };
})(window);
