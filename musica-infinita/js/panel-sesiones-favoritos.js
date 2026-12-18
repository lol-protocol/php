/*
 * La lista de favoritos del panel y el botón de guardar el que suena.
 *
 * Solo navegador. Parte del panel de sesiones (ver panel-sesiones.js): se carga antes de él.
 */
(function (raiz) {
  'use strict';

  const S = raiz.Sesiones;
  const G = raiz.Generador;

  const { fecha, boton, fila, celda, nombreEstilo } = raiz.PanelSesionesAyudas;

  function montar(espacio) {
    const { app, $, datos, opciones, guardar, tocarConfiguracion } = espacio;

    function pintarFavoritos() {
      const ul = $('lista-fav');
      ul.textContent = '';
      $('s-n-fav').textContent = datos.favoritos.length ? '(' + datos.favoritos.length + ')' : '';
      for (const f of datos.favoritos) {
        const li = fila();
        const meta = nombreEstilo(f.ajustes.estilo || 'auto') + ' · ' + f.canciones.length + ' canciones · ' + fecha(f.creado);
        li.append(
          boton('▶', 'Tocar desde el principio', function () { tocarConfiguracion(f, f.nombre); }),
          celda('nombre', f.nombre, 'Semilla: ' + f.semilla),
          celda('meta', (f.generador && f.generador !== G.VERSION ? '⚠ ' : '') + meta)
        );
        li.append(
          boton('✎', 'Cambiar el nombre', function () {
            const n = raiz.prompt('Nombre del favorito:', f.nombre);
            if (n == null) return;
            datos.favoritos = S.renombrarFavorito(datos.favoritos, f.id, n);
            guardar();
            espacio.pintarTodo();
          }),
          boton('✕', 'Quitar de favoritos', function () {
            if (!raiz.confirm('¿Quitar «' + f.nombre + '» de los favoritos?')) return;
            const q = S.quitarFavorito(datos.favoritos, datos.listas, f.id);
            datos.favoritos = q.favoritos;
            datos.listas = q.listas;
            guardar();
            espacio.pintarTodo();
          })
        );
        ul.append(li);
      }
    }

    function guardarFavorito(conf, nombreSugerido) {
      if (!conf) {
        app.avisar('Empieza la música primero: un favorito guarda lo que está sonando.');
        return;
      }
      const nombre = raiz.prompt('Nombre del favorito:', nombreSugerido || 'Semilla ' + conf.semilla);
      if (nombre == null) return;
      const f = S.crearFavorito({ nombre: nombre, semilla: conf.semilla, ajustes: conf.ajustes, canciones: conf.canciones, pistas: conf.pistas, generador: conf.generador }, datos.favoritos, opciones);
      if (!f) return;
      const r = S.agregarFavorito(datos.favoritos, f);
      if (r.duplicado) {
        app.avisar('Ya tienes esa configuración guardada como «' + r.duplicado.nombre + '».');
        return;
      }
      if (r.lleno) {
        app.avisar('Llegaste al tope de ' + S.MAX.favoritos + ' favoritos: quita alguno.');
        return;
      }
      datos.favoritos = r.lista;
      guardar();
      espacio.pintarTodo();
      app.avisar('Favorito «' + f.nombre + '» guardado.');
    }

    $('fav-guardar').addEventListener('click', function () { guardarFavorito(app.configuracionActual()); });

    Object.assign(espacio, { pintarFavoritos: pintarFavoritos, guardarFavorito: guardarFavorito });
  }

  raiz.PanelSesionesFavoritos = { montar: montar };
})(window);
