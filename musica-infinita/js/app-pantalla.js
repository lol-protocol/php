/*
 * Piezas de la pantalla: aviso, deslizadores, volumen, silencio, panel, descarga y pantalla completa.
 *
 * Solo navegador. Parte de la aplicación (ver app.js): se carga antes de app.js.
 */
(function () {
  'use strict';

  const { acotar } = window.Utilidades;
  const AppMusica = window.AppMusica;
  const { $, estado, guardarAjustes } = AppMusica;


  let avisoTimer = null;

  function avisar(texto) {
    const el = $('aviso');
    el.textContent = texto;
    el.hidden = false;
    clearTimeout(avisoTimer);
    avisoTimer = setTimeout(function () { el.hidden = true; }, 6000);
  }

  const controles = {}; // los deslizadores por clave de ajuste, para ponerlos desde fuera (favoritos, importar)

  function enlazarRango(id, clave, alCambiar, formato) {
    const el = $(id);
    const v = $('v-' + id);
    el.value = estado.ajustes[clave];
    const pintar = function () {
      if (v) v.textContent = formato ? formato(Number(el.value)) : el.value;
    };
    pintar();
    controles[clave] = { el: el, pintar: pintar };
    el.addEventListener('input', function () {
      estado.ajustes[clave] = el.value;
      pintar();
      guardarAjustes();
      if (alCambiar) alCambiar(Number(el.value));
    });
  }

  function marcarTodas(v) {
    for (const c of estado.canciones) if (c.analisis) c.activo = v;
    AppMusica.guardarApagados();
    AppMusica.pintarLista();
    AppMusica.actualizarGenerador();
  }

  const ATAJOS = 'Atajos: espacio reproduce o pausa · N otra sección · V visualización · P ajuste de la MilkDrop · F pantalla completa · R grabar · H oculta el panel · ↑ ↓ volumen · M silencio';

  /** Sube o baja el volumen (en pasos de 5 %) moviendo el mismo deslizador, así se guarda y se pinta como si lo movieras. */
  function cambiarVolumen(paso) {
    const c = controles.volumen;
    if (!c) return;
    const nuevo = acotar(Math.round((Number(c.el.value) + paso) * 100) / 100, 0, 1);
    c.el.value = nuevo;
    c.el.dispatchEvent(new Event('input'));
    avisar('Volumen ' + Math.round(nuevo * 100) + ' %');
  }

  /** Silencio y vuelta, sin tocar el ajuste de volumen guardado. */
  function alternarSilencio() {
    estado.silenciado = !estado.silenciado;
    if (estado.motor) estado.motor.ponerVolumen(estado.silenciado ? 0 : Number(estado.ajustes.volumen));
    avisar(estado.silenciado ? 'Silencio (M para volver)' : 'Sonido');
  }

  function ocultarPanel() {
    const p = $('panel');
    p.classList.toggle('oculto');
    $('pantallita').classList.toggle('oculto', p.classList.contains('oculto'));
  }

  function descargar(blob, nombre) {
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = nombre;
    document.body.append(a);
    a.click();
    a.remove();
    setTimeout(function () { URL.revokeObjectURL(a.href); }, 60000);
  }

  function pantallaCompleta() {
    if (document.fullscreenElement) document.exitFullscreen();
    else document.documentElement.requestFullscreen().catch(function () {});
  }

  Object.assign(AppMusica, {
    avisar: avisar,
    controles: controles,
    enlazarRango: enlazarRango,
    marcarTodas: marcarTodas,
    ATAJOS: ATAJOS,
    cambiarVolumen: cambiarVolumen,
    alternarSilencio: alternarSilencio,
    ocultarPanel: ocultarPanel,
    descargar: descargar,
    pantallaCompleta: pantallaCompleta,
  });
})();
