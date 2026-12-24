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

  const canvas = document.getElementById('escena');
  const aviso = document.getElementById('aviso');
  const lista = document.getElementById('lista-astros');
  const ficha = document.getElementById('ficha');
  const botonGirar = document.getElementById('girar');
  const botonReiniciar = document.getElementById('reiniciar');
  const deslizadorVelocidad = document.getElementById('velocidad');
  const selectorIdioma = document.getElementById('idioma');
  const textoVelocidad = document.getElementById('velocidad-texto');

  function avisar(texto) {
    aviso.hidden = false;
    aviso.textContent = texto;
  }

  // Sin WebGL2 no hay nada que dibujar: se dice por qué y se quita el lienzo. La lista y la ficha siguen funcionando.
  function quedarSinLienzo(motivo) {
    contexto.gl = null;
    canvas.hidden = true;
    avisar(motivo);
  }

  // ---------- WebGL ----------

  // `contexto.gl` queda en null si el navegador no tiene WebGL2; `perdido` es true mientras se recupera.
  const contexto = { gl: null, perdido: false };
  try {
    contexto.gl = canvas.getContext('webgl2', { antialias: true, alpha: false });
  } catch {
    contexto.gl = null;
  }
  if (!contexto.gl) {
    quedarSinLienzo('Este navegador no tiene WebGL2, así que no se pueden dibujar los astros. La ficha de cada uno sigue disponible.');
  }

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

  function bucle(ahora) {
    if (!estado.ultimoTiempo) estado.ultimoTiempo = ahora;
    const dt = Math.min((ahora - estado.ultimoTiempo) / 1000, 0.1);
    estado.ultimoTiempo = ahora;
    const girando = estado.girando && !entrada.hayPunteros();
    if (girando) estado.giro += dt * estado.velocidad;
    // Generar un astro nuevo bloquea la página unas décimas de segundo: se deja pasar un cuadro para que se vean antes su
    // ficha y su botón marcado.
    if (estado.esperaPintar) {
      estado.esperaPintar = false;
      requestAnimationFrame(bucle);
      return;
    }
    // Dibujar a 60 cuadros por segundo una imagen quieta gasta batería sin mostrar nada nuevo.
    if (girando || estado.sucio) {
      estado.sucio = false;
      dibujante.dibujar();
      canvas.removeAttribute('aria-busy');
    }
    requestAnimationFrame(bucle);
  }

  // Si el navegador pierde el contexto WebGL (poca memoria, cambio de tarjeta gráfica), el visor lo recupera solo.
  // Sin preventDefault en "lost", el navegador no intenta restaurarlo y el visor se queda congelado.
  canvas.addEventListener('webglcontextlost', function (e) {
    e.preventDefault();
    contexto.perdido = true;
    avisar('Se perdió el contexto gráfico. Se intentará recuperar solo.');
  });
  canvas.addEventListener('webglcontextrestored', function () {
    astrosEnGpu.vaciar();   // las texturas del contexto anterior ya no existen: no se liberan, se descartan
    try {
      recursos.inicializar();
      contexto.perdido = false;
      aviso.hidden = true;
      if (estado.actual) astrosEnGpu.preparar(estado.actual);
      pedirDibujo();
    } catch (err) {
      avisar('No se pudo recuperar WebGL: ' + err.message);
    }
  });

  // ---------- Ficha, lista y controles ----------

  const nombreDe = id => NOMBRES.nombreEn(DATOS.astros.find(x => x.id === id), estado.idioma, DATOS_NOMBRES);
  const mostrarFicha = () => V.ficha.mostrarFicha(ficha, canvas, estado.actual, DATOS.astros, nombreDe(estado.actual.id));

  function seleccionar(id) {
    const a = DATOS.astros.find(x => x.id === id);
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

  function actualizarControlesGiro() {
    botonGirar.setAttribute('aria-pressed', String(estado.girando));
    botonGirar.textContent = estado.girando ? 'Pausar giro' : 'Girar';
    deslizadorVelocidad.value = String(estado.velocidad);
    textoVelocidad.textContent = 'una vuelta cada ' + AJUSTES.segundosPorVuelta(estado.velocidad) + ' s';
  }

  botonGirar.addEventListener('click', function () {
    estado.girando = !estado.girando;
    actualizarControlesGiro();
    guardado.guardar(estado);
  });
  deslizadorVelocidad.addEventListener('input', function () {
    estado.velocidad = AJUSTES.limitarVelocidad(deslizadorVelocidad.value);
    actualizarControlesGiro();
    guardado.guardar(estado);
  });
  selectorIdioma.addEventListener('change', function () {
    estado.idioma = NOMBRES.idiomaValido(selectorIdioma.value, DATOS_NOMBRES);
    V.ficha.nombrarLista(lista, nombreDe);
    mostrarFicha();
    guardado.guardar(estado);
  });
  botonReiniciar.addEventListener('click', function () {
    V.entrada.aplicarVista(estado, CAMARA.aplicarAccion(estado, { reiniciar: true }));
    pedirDibujo();
  });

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
  V.ficha.llenarIdiomas(selectorIdioma, DATOS_NOMBRES.idiomas);
  selectorIdioma.value = estado.idioma;
  deslizadorVelocidad.min = String(AJUSTES.VELOCIDAD_MINIMA);
  deslizadorVelocidad.max = String(AJUSTES.VELOCIDAD_MAXIMA);
  actualizarControlesGiro();
  if (contexto.gl) {
    try {
      recursos.inicializar();
    } catch (e) {
      quedarSinLienzo('No se pudo preparar WebGL: ' + e.message);
    }
  }
  seleccionar(pedido() || 'tierra');
  if (contexto.gl) requestAnimationFrame(bucle);
})();
