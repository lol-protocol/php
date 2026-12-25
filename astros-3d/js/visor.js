/*
 * Visor WebGL2 de los astros: arma las piezas de js/visor/ y arranca. Sin dependencias: matrices, geometría y
 * shaders a mano. Usa window.ASTROS_DATOS (datos/generado/astros.js) y window.AstrosTexturas (js/texturas.js).
 *
 * Todos los cuerpos se dibujan con radio 1: el visor no está a escala. Los tamaños
 * reales están en la ficha. Los giros tampoco: todos giran igual de rápido para que se vean.
 */
(function () {
  'use strict';

  const DATOS = window.ASTROS_DATOS;
  const AJUSTES = window.AstrosAjustes;
  const CAMARA = window.AstrosCamara;
  const V = window.AstrosVisor;
  const NOMBRES = window.AstrosNombres;
  const DATOS_NOMBRES = window.ASTROS_NOMBRES;

  const porId = id => document.getElementById(id);
  const canvas = porId('escena');
  const lista = porId('lista-astros');
  const ficha = porId('ficha');

  // ---------- WebGL ----------

  const webgl = V.contexto.crearContexto(canvas, porId('aviso'));
  const contexto = webgl.contexto;

  // ---------- Estado ----------

  const reducirMovimiento = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const guardado = V.ajustesGuardados.crearAjustesGuardados(() => window.localStorage);
  const recordado = guardado.leer();
  const inicial = AJUSTES.ajustesIniciales(recordado, reducirMovimiento);

  const estado = {
    actual: null,
    yaw: CAMARA.VISTA_INICIAL.yaw,
    pitch: CAMARA.VISTA_INICIAL.pitch,
    distancia: CAMARA.VISTA_INICIAL.distancia,
    giro: 0,
    girando: inicial.girando,
    velocidad: inicial.velocidad,
    idioma: NOMBRES.idiomaValido(recordado && recordado.idioma, DATOS_NOMBRES),   // el de los nombres de los astros
    esperaPintar: false,   // hay un astro nuevo elegido y falta que el navegador pinte su ficha antes de generarlo
    sucio: true    // algo cambió y hay que dibujar; con el astro quieto no se dibuja nada más
  };

  function pedirDibujo() {
    estado.sucio = true;
  }

  // Si cambia el tamaño del lienzo (girar el teléfono, cambiar la ventana), hay que volver a dibujar.
  if (window.ResizeObserver) new ResizeObserver(pedirDibujo).observe(canvas);

  const gpu = contexto.gl ? V.gpu.crearGpu(contexto.gl) : null;
  const recursos = gpu ? V.recursos.crearRecursos(gpu) : null;
  const astrosEnGpu = gpu ? V.astrosEnGpu.crearAstrosEnGpu(contexto.gl, gpu, contexto) : null;
  const dibujante = gpu ? V.dibujante.crearDibujante(canvas, contexto, gpu, recursos, estado, astrosEnGpu) : null;
  const entrada = V.entrada.conectarEntrada(canvas, estado, pedirDibujo);

  webgl.vigilarPerdida(function () {
    astrosEnGpu.vaciar();   // las texturas del contexto anterior ya no existen: no se liberan, se descartan
    recursos.inicializar();
    contexto.perdido = false;
    if (estado.actual) astrosEnGpu.preparar(estado.actual);
    pedirDibujo();
  });

  // ---------- Ficha, lista y controles ----------

  const astroDe = id => DATOS.astros.find(x => x.id === id);
  const nombreDe = id => NOMBRES.nombreEn(astroDe(id), estado.idioma, DATOS_NOMBRES);
  const mostrarFicha = () => V.ficha.mostrarFicha(ficha, canvas, estado.actual, DATOS.astros, nombreDe(estado.actual.id));

  function seleccionar(id) {
    const a = astroDe(id);
    if (!a) return;
    estado.actual = a;
    V.ficha.marcarElegido(lista, id);
    mostrarFicha();
    // Con el contexto perdido no se genera nada: al recuperarlo se prepara el astro elegido.
    if (!contexto.gl || contexto.perdido) return;
    // Las texturas se generan la primera vez, en el bucle. Mientras tanto se ve la ficha y el lienzo, con el astro anterior,
    // queda atenuado (css/visor.css).
    if (!astrosEnGpu.estaListo(id)) {
      estado.esperaPintar = true;
      canvas.setAttribute('aria-busy', 'true');
    }
    pedirDibujo();
  }

  V.controles.conectarControles(
    { girar: porId('girar'), velocidad: porId('velocidad'), textoVelocidad: porId('velocidad-texto'), idioma: porId('idioma'), reiniciar: porId('reiniciar') },
    estado,
    {
      datosNombres: DATOS_NOMBRES,
      guardado: guardado,
      pedirDibujo: pedirDibujo,
      alCambiarIdioma: function () {
        V.ficha.nombrarLista(lista, nombreDe);
        mostrarFicha();
      }
    }
  );

  // ---------- Arranque ----------

  // La dirección nombra el astro que se ve (index.html#marte): se puede enlazar, y volver atrás lo repone.
  const pedido = () => V.enlaces.astroDelFragmento(window.location.hash, DATOS.astros);
  window.addEventListener('hashchange', function () {
    if (pedido()) seleccionar(pedido());
  });
  V.ficha.construirLista(lista, DATOS.astros, function (id) {
    window.history.replaceState(null, '', '#' + id);
    seleccionar(id);
  });
  V.ficha.nombrarLista(lista, nombreDe);
  if (contexto.gl) {
    try {
      recursos.inicializar();
    } catch (e) {
      webgl.quedarSinLienzo('No se pudo preparar WebGL: ' + e.message);
    }
  }
  seleccionar(pedido() || 'tierra');
  if (contexto.gl) V.bucle.arrancarBucle(canvas, estado, entrada, dibujante);
})();
