/*
 * El reproductor de listas: arrancar, parar, pasar al siguiente elemento y el texto de estado.
 *
 * Solo navegador. Parte del panel de sesiones (ver panel-sesiones.js): se carga antes de él.
 */
(function (raiz) {
  'use strict';

  const S = raiz.Sesiones;

  const { duracion } = raiz.PanelSesionesAyudas;

  function montar(espacio) {
    const { app, $, estado, datos, tocarConfiguracion } = espacio;

    function textoEstado() {
      if (!espacio.reproduccion) return '';
      const l = datos.listas.find(function (x) { return x.id === espacio.reproduccion.lista; });
      if (!l) return '';
      let t = 'Lista «' + l.nombre + '»: elemento ' + (espacio.reproduccion.indice + 1) + ' de ' + l.items.length;
      if (espacio.reproduccion.hasta != null && estado.ctx) t += ' · quedan ' + duracion(Math.max(0, Math.round(espacio.reproduccion.hasta - estado.ctx.currentTime)));
      else if (espacio.reproduccion.midiId) t += ' · hasta que termine el MIDI';
      return t;
    }

    /**
     * Arranca un elemento (un favorito o un MIDI) de la reproducción `mia`. Devuelve 'tocado', 'fallo' (no
     * arrancó: se salta al siguiente) o 'cambiada' (durante el await la pararon o empezaron otra: se suelta).
     */
    async function tocarElemento(mia, r) {
      try {
        if (r.favorito) {
          await tocarConfiguracion(r.favorito, r.favorito.nombre);
          if (espacio.reproduccion !== mia) return 'cambiada'; // la pararon (o empezaron otra) mientras arrancaba
          mia.hasta = estado.ctx.currentTime + r.minutos * 60;
        } else {
          mia.midiId = r.cancion.id;
          const c = estado.canciones.find(function (x) { return x.id === r.cancion.id; });
          await app.tocarMidi(c);
          if (espacio.reproduccion !== mia) return 'cambiada';
        }
      } catch (err) {
        // no arrancó: se salta al siguiente en vez de dejar la lista parada en este
        if (espacio.reproduccion !== mia) return 'cambiada';
        mia.midiId = null;
        mia.hasta = null;
        return 'fallo';
      }
      return 'tocado';
    }

    /** Se acabó la lista (o no había nada que tocar): avisa y, si venía de un MIDI, reanuda la música infinita. */
    function terminarLista(mia, l, saltados) {
      if (espacio.reproduccion !== mia) return;
      const termino = l && l.items.length ? 'La lista terminó; sigue la música infinita.' : 'La lista está vacía.';
      espacio.reproduccion = null;
      // si el último fue un MIDI, la música infinita se reanuda (el gancho ya no está de por medio)
      if (estado.modo === 'midi') app.volverAInfinito();
      app.avisar(saltados && l && l.items.length ? 'Ningún elemento de la lista se pudo tocar.' : termino);
      espacio.pintarListas();
      $('lista-estado').textContent = '';
    }

    /**
     * Pasa al siguiente elemento que se pueda tocar; si no queda ninguno, termina la lista.
     * Durante un await pueden pararla o empezar otra: `mia` es la reproducción que esta llamada
     * atiende, y si `reproduccion` ya es otra (o ninguna) se suelta sin tocar nada.
     */
    async function avanzar() {
      const mia = espacio.reproduccion;
      if (!mia || mia.ocupado) return;
      mia.ocupado = true;
      try {
        const l = datos.listas.find(function (x) { return x.id === mia.lista; });
        let saltados = 0;
        for (let intento = 0; l && intento <= l.items.length; intento++) {
          const i = S.siguiente(l, mia.rep, Math.random);
          if (i === null) break;
          const r = espacio.resolver(l)[i];
          if (!r.ok) {
            saltados++;
            continue;
          }
          mia.indice = i;
          mia.midiId = null;
          mia.hasta = null;
          const resultado = await tocarElemento(mia, r);
          if (resultado === 'cambiada') return;
          if (resultado === 'fallo') {
            saltados++;
            continue;
          }
          if (saltados) app.avisar(saltados + ' elemento(s) de la lista no se pudieron tocar y se saltaron.');
          espacio.pintarListas();
          $('lista-estado').textContent = textoEstado();
          return;
        }
        terminarLista(mia, l, saltados);
      } finally {
        mia.ocupado = false;
      }
    }

    $('lista-tocar').addEventListener('click', function () {
      const l = espacio.lista();
      if (!l || !l.items.length) {
        app.avisar('Agrega algo a la lista primero.');
        return;
      }
      espacio.reproduccion = { lista: l.id, rep: S.nuevaReproduccion(), indice: -1, hasta: null, midiId: null, ocupado: false };
      avanzar();
    });
    $('lista-parar').addEventListener('click', function () {
      espacio.reproduccion = null;
      $('lista-estado').textContent = '';
      espacio.pintarListas();
    });

    Object.assign(espacio, { textoEstado: textoEstado, avanzar: avanzar });
  }

  raiz.PanelSesionesReproductor = { montar: montar };
})(window);
