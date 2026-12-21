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

    function pintarListas() {
      $('s-n-listas').textContent = datos.listas.length ? '(' + datos.listas.length + ')' : '';
      const sel = $('lista-sel');
      sel.textContent = '';
      for (const l of datos.listas) {
        const o = document.createElement('option');
        o.value = l.id;
        o.textContent = l.nombre + ' (' + l.items.length + ')';
        sel.append(o);
      }
      if (!lista() && datos.listas.length) espacio.listaActual = datos.listas[0].id;
      if (espacio.listaActual) sel.value = espacio.listaActual;
      const l = lista();
      $('lista-aleatorio').checked = !!(l && l.modo === 'aleatorio');
      $('lista-repetir').checked = !!(l && l.repetir);
      for (const id of ['lista-renombrar', 'lista-borrar', 'lista-aleatorio', 'lista-repetir', 'lista-tocar', 'lista-agregar-fav-btn', 'lista-agregar-midi-btn']) $(id).disabled = !l;
      $('lista-parar').disabled = !espacio.reproduccion;

      const selF = $('lista-agregar-fav');
      selF.textContent = '';
      for (const f of datos.favoritos) {
        const o = document.createElement('option');
        o.value = f.id;
        o.textContent = f.nombre;
        selF.append(o);
      }
      const selM = $('lista-agregar-midi');
      selM.textContent = '';
      for (const c of estado.canciones) {
        if (!c.midi) continue;
        const o = document.createElement('option');
        o.value = c.id;
        o.textContent = c.nombre;
        selM.append(o);
      }

      const ol = $('lista-items');
      ol.textContent = '';
      if (!l) return;
      const res = resolver(l);
      l.items.forEach(function (item, i) {
        const r = res[i];
        const li = fila((r.ok ? '' : 'roto ') + (espacio.reproduccion && espacio.reproduccion.lista === l.id && espacio.reproduccion.indice === i ? 'sonando' : ''));
        li.append(
          celda('nombre', nombreItem(r), r.ok ? '' : r.motivo),
          celda('meta', item.tipo === 'favorito' ? item.minutos + ' min' : 'tal cual'),
          boton('↑', 'Subir', function () { reemplazarLista(S.moverItem(l, i, -1)); }),
          boton('↓', 'Bajar', function () { reemplazarLista(S.moverItem(l, i, 1)); }),
          boton('✕', 'Quitar de la lista', function () { reemplazarLista(S.quitarItem(l, i)); })
        );
        ol.append(li);
      });
    }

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

    Object.assign(espacio, { lista: lista, reemplazarLista: reemplazarLista, nombreItem: nombreItem, resolver: resolver, pintarListas: pintarListas });
  }

  raiz.PanelSesionesListas = { montar: montar };
})(window);
