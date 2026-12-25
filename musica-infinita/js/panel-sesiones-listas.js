/*
 * Las listas de reproducción del panel: elegir, crear, renombrar, borrar y editar sus elementos.
 *
 * Solo navegador. Parte del panel de sesiones (ver panel-sesiones.js): se carga antes de él.
 */
(function (raiz) {
  'use strict';

  const S = raiz.Sesiones;

  const { boton, fila, celda } = raiz.PanelSesionesAyudas;

  function montar(espacio) {
    const { app, $, estado, datos, guardar } = espacio;

    function lista() {
      return datos.listas.find(function (l) { return l.id === espacio.listaActual; }) || null;
    }

    function reemplazarLista(nueva) {
      datos.listas = datos.listas.map(function (l) { return l.id === nueva.id ? nueva : l; });
      guardar();
      pintarListas();
    }

    function nombreItem(r) {
      if (r.item.tipo === 'favorito') return r.favorito ? r.favorito.nombre : 'favorito borrado';
      return r.cancion ? r.cancion.nombre : r.item.ref;
    }

    function resolver(l) {
      return S.resolverItems(l, datos.favoritos, estado.canciones.map(function (c) { return { id: c.id, nombre: c.nombre, tieneMidi: !!c.midi }; }));
    }

    /** Vacía un desplegable y le pone una opción por cada elemento (valor y texto salen de las funciones dadas). */
    function llenarOpciones(sel, elementos, valor, texto) {
      sel.textContent = '';
      for (const x of elementos) {
        const o = document.createElement('option');
        o.value = valor(x);
        o.textContent = texto(x);
        sel.append(o);
      }
    }

    /** Los controles de la lista elegida: su modo, si repite y cuáles se pueden usar. */
    function pintarControles(l) {
      $('lista-aleatorio').checked = !!(l && l.modo === 'aleatorio');
      $('lista-repetir').checked = !!(l && l.repetir);
      for (const id of ['lista-renombrar', 'lista-borrar', 'lista-aleatorio', 'lista-repetir', 'lista-tocar', 'lista-agregar-fav-btn', 'lista-agregar-midi-btn']) $(id).disabled = !l;
      $('lista-parar').disabled = !espacio.reproduccion;
    }

    /** Un elemento de la lista: su nombre, lo que dura y los botones para subirlo, bajarlo y quitarlo. */
    function filaItem(l, i, r) {
      const item = l.items[i];
      const sonando = espacio.reproduccion && espacio.reproduccion.lista === l.id && espacio.reproduccion.indice === i;
      const li = fila((r.ok ? '' : 'roto ') + (sonando ? 'sonando' : ''));
      li.append(
        celda('nombre', nombreItem(r), r.ok ? '' : r.motivo),
        celda('meta', item.tipo === 'favorito' ? item.minutos + ' min' : 'tal cual'),
        boton('↑', 'Subir', function () { reemplazarLista(S.moverItem(l, i, -1)); }),
        boton('↓', 'Bajar', function () { reemplazarLista(S.moverItem(l, i, 1)); }),
        boton('✕', 'Quitar de la lista', function () { reemplazarLista(S.quitarItem(l, i)); })
      );
      return li;
    }

    function pintarListas() {
      $('s-n-listas').textContent = datos.listas.length ? '(' + datos.listas.length + ')' : '';
      const sel = $('lista-sel');
      llenarOpciones(sel, datos.listas, function (l) { return l.id; }, function (l) { return l.nombre + ' (' + l.items.length + ')'; });
      if (!lista() && datos.listas.length) espacio.listaActual = datos.listas[0].id;
      if (espacio.listaActual) sel.value = espacio.listaActual;
      const l = lista();
      pintarControles(l);
      llenarOpciones($('lista-agregar-fav'), datos.favoritos, function (f) { return f.id; }, function (f) { return f.nombre; });
      llenarOpciones($('lista-agregar-midi'), estado.canciones.filter(function (c) { return c.midi; }), function (c) { return c.id; }, function (c) { return c.nombre; });

      const ol = $('lista-items');
      ol.textContent = '';
      if (!l) return;
      const res = resolver(l);
      l.items.forEach(function (item, i) { ol.append(filaItem(l, i, res[i])); });
    }

    /** Elegir, crear, renombrar y borrar listas. */
    function cablearListas() {
      $('lista-sel').addEventListener('change', function (e) {
        espacio.listaActual = e.target.value;
        pintarListas();
      });
      $('lista-nueva').addEventListener('click', function () {
        const n = raiz.prompt('Nombre de la lista:', 'Mi lista');
        if (n == null) return;
        if (datos.listas.length >= S.MAX.listas) {
          app.avisar('Llegaste al tope de ' + S.MAX.listas + ' listas.');
          return;
        }
        const l = S.crearLista(n, datos.listas);
        datos.listas = datos.listas.concat([l]);
        espacio.listaActual = l.id;
        guardar();
        pintarListas();
      });
      $('lista-renombrar').addEventListener('click', function () {
        const l = lista();
        const n = raiz.prompt('Nombre de la lista:', l.nombre);
        if (n == null) return;
        reemplazarLista(S.validarLista(Object.assign({}, l, { nombre: n })));
      });
      $('lista-borrar').addEventListener('click', function () {
        const l = lista();
        if (!raiz.confirm('¿Borrar la lista «' + l.nombre + '»?')) return;
        if (espacio.reproduccion && espacio.reproduccion.lista === l.id) {
          espacio.reproduccion = null;
          $('lista-estado').textContent = '';
        }
        datos.listas = datos.listas.filter(function (x) { return x.id !== l.id; });
        espacio.listaActual = datos.listas.length ? datos.listas[0].id : null;
        guardar();
        pintarListas();
      });
    }

    /** El modo, la repetición y agregar favoritos y MIDI a la lista elegida. */
    function cablearEdicion() {
      $('lista-aleatorio').addEventListener('change', function (e) {
        reemplazarLista(Object.assign({}, lista(), { modo: e.target.checked ? 'aleatorio' : 'orden' }));
      });
      $('lista-repetir').addEventListener('change', function (e) {
        reemplazarLista(Object.assign({}, lista(), { repetir: e.target.checked }));
      });
      $('lista-agregar-fav-btn').addEventListener('click', function () {
        const ref = $('lista-agregar-fav').value;
        if (!ref) {
          app.avisar('Primero guarda algún favorito.');
          return;
        }
        reemplazarLista(S.agregarItem(lista(), { tipo: 'favorito', ref: ref, minutos: Number($('lista-minutos').value) || 5 }));
      });
      $('lista-agregar-midi-btn').addEventListener('click', function () {
        const ref = $('lista-agregar-midi').value;
        if (ref) reemplazarLista(S.agregarItem(lista(), { tipo: 'midi', ref: ref }));
      });
    }

    cablearListas();
    cablearEdicion();

    Object.assign(espacio, { lista: lista, reemplazarLista: reemplazarLista, nombreItem: nombreItem, resolver: resolver, pintarListas: pintarListas });
  }

  raiz.PanelSesionesListas = { montar: montar };
})(window);
