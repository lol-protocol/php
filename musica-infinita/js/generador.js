/*
 * Generador de música infinita a partir de canciones analizadas (analisis.js).
 *
 * Funciones puras y deterministas (misma semilla, misma música): no toca Web Audio. Entrega
 * eventos de nota con su tiempo en segundos; quien los toca es sintetizador.js.
 *
 * Cómo compone:
 *   - La música avanza en secciones (de 4 a 6 bloques de 2 a 4 compases), cada una con su
 *     tonalidad, su tempo, su estilo (instrumentos y patrones) y una forma (A A' B A, ...).
 *   - Cada bloque nuevo es una cita o una frase libre. Una cita toma una frase real de una
 *     de las canciones, con sus acordes, y la lleva a la tonalidad de la sección (en grados,
 *     así suena igual de reconocible); según la «variación», la adorna o le cambia el ritmo.
 *     Una frase libre sale de una cadena de Markov (de orden 1 a 3) entrenada con los
 *     intervalos y ritmos de todas las melodías, sobre una progresión que sale de otra cadena
 *     entrenada con los acordes.
 *   - La «fidelidad» decide cuántos bloques son citas: 1 suena casi a las canciones, 0 es
 *     música nueva con su estilo.
 *   - Entre secciones modula (a la relativa, a la dominante, un tono arriba...), cambia el
 *     tempo de a poco y, si el estilo es automático, de instrumentos.
 *   - Color modal: una sección puede tocar sus frases libres en dórico, frigio, mixolidio o
 *     lidio (según sea mayor o menor la canción de la que parte), con progresiones propias
 *     del modo. Las citas siguen en el modo original de su canción.
 *   - Cadencias: cada frase libre cierra con sentido. La primera de cada pareja termina en
 *     semicadencia (sobre la dominante) y la última de la sección en cadencia auténtica
 *     (dominante a tónica, o la del modo), con la melodía cayendo sobre la tónica.
 *   - Contramelodía: una segunda voz que va en terceras por debajo de la melodía o le
 *     responde en sus silencios con notas del acorde, en sentido contrario.
 *   - Compás: cada sección toma el de su canción (3/4 o 4/4), y a veces cambia al otro;
 *     las citas se sacan de canciones del mismo compás cuando las hay.
 *
 * Las piezas que no dependen del resto viven en módulos aparte, que este archivo importa y
 * vuelve a exportar (la API pública no cambia): azar.js (semilla), estilos.js, baterias.js y
 * progresiones.js (solo datos), patrones.js (acordes, bajo y arpegio), voces.js (conducción
 * de voces y eventos de un MIDI) y generador-modelo.js (cadenas de Markov). Los métodos de Generador
 * se reparten por tema: generador-secciones.js, generador-frases.js, generador-melodia.js, generador-variacion.js y generador-arreglo.js.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;

  const { crearAzar, semillaDeTexto } = enNode ? require('./azar.js') : raiz.Azar;
  const { ESTILOS } = enNode ? require('./estilos.js') : raiz.Estilos;
  const { GRADO_MIN, GRADO_MAX } = enNode ? require('./progresiones.js') : raiz.Progresiones;
  const { conducir, eventosDeMidi } = enNode ? require('./voces.js') : raiz.Voces;
  const { entrenar } = enNode ? require('./generador-modelo.js') : raiz.GeneradorModelo;
  const metodosSecciones = (enNode ? require('./generador-secciones.js') : raiz.GeneradorSecciones).metodos;
  const metodosFrases = (enNode ? require('./generador-frases.js') : raiz.GeneradorFrases).metodos;
  const metodosMelodia = (enNode ? require('./generador-melodia.js') : raiz.GeneradorMelodia).metodos;
  const metodosVariacion = (enNode ? require('./generador-variacion.js') : raiz.GeneradorVariacion).metodos;
  const metodosArreglo = (enNode ? require('./generador-arreglo.js') : raiz.GeneradorArreglo).metodos;

  // ------------------------------------------------------------ el generador

  /** El estilo fijo que se pidió, o null (lo elige el generador) si es «auto» o no existe: un nombre desconocido rompería la sección. */
  function estiloFijoDe(estilo) {
    return estilo && estilo !== 'auto' && Object.prototype.hasOwnProperty.call(ESTILOS, estilo) ? estilo : null;
  }

  function Generador(opciones) {
    opciones = opciones || {};
    this.semilla = opciones.semilla == null ? Date.now() >>> 0 : typeof opciones.semilla === 'string' ? semillaDeTexto(opciones.semilla) : opciones.semilla >>> 0;
    this.azar = crearAzar(this.semilla);
    this.fidelidad = opciones.fidelidad == null ? 0.6 : opciones.fidelidad;
    this.variacion = opciones.variacion == null ? 0.4 : opciones.variacion;
    this.estiloFijo = estiloFijoDe(opciones.estilo);
    this.tempoFactor = opciones.tempo || 1;
    this.humanizar = opciones.humanizar == null ? true : opciones.humanizar;
    this.colorModal = opciones.colorModal == null ? 0.3 : opciones.colorModal; // probabilidad de que una sección sea modal
    this.contra = opciones.contra == null ? 0.6 : opciones.contra; // 0: sin contramelodía; 0,6: la de cada estilo
    this.cambiosCompas = opciones.cambiosCompas == null ? 0.15 : opciones.cambiosCompas; // probabilidad de cambiar 3/4 y 4/4
    this.cola = [];
    this.t = Number.isFinite(Number(opciones.inicio)) ? Number(opciones.inicio) : 0; // segundos: fin de lo ya generado
    this.seccion = null;
    this.numSeccion = 0;
    this.voicing = null;
    this.ultimoTono = null;
    this.ponerCanciones(opciones.canciones || []);
  }

  Generador.prototype.ponerCanciones = function (canciones) {
    this.canciones = canciones.filter(function (c) {
      return c && c.melodia && c.melodia.length && c.frases && c.frases.length;
    });
    this.modelo = entrenar(this.canciones);
  };

  Generador.prototype.configurar = function (o) {
    if (o.fidelidad != null) this.fidelidad = o.fidelidad;
    if (o.variacion != null) this.variacion = o.variacion;
    if (o.estilo !== undefined) this.estiloFijo = estiloFijoDe(o.estilo);
    if (o.tempo != null) this.tempoFactor = o.tempo;
    if (o.colorModal != null) this.colorModal = o.colorModal;
    if (o.contra != null) this.contra = o.contra;
    if (o.cambiosCompas != null) this.cambiosCompas = o.cambiosCompas;
    if (o.canciones) this.ponerCanciones(o.canciones);
  };

  /** Eventos con inicio antes de tHasta (segundos), en orden. Genera lo que haga falta. */
  Generador.prototype.eventosHasta = function (tHasta) {
    // sin tope de bloques (una exportación pide horas de una vez); solo se corta si, por un
    // error, los bloques dejaran de avanzar en el tiempo
    let sinAvance = 0;
    while (this.t < tHasta + 0.5) {
      const antes = this.t;
      this.generarBloque();
      if (this.t > antes) sinAvance = 0;
      else if (++sinAvance > 8) break;
    }
    this.cola.sort(function (a, b) {
      return a.t - b.t;
    });
    let n = 0;
    while (n < this.cola.length && this.cola[n].t < tHasta) n++;
    return this.cola.splice(0, n);
  };

  /** Corta lo que venga después de tCorte y empieza una sección nueva ahí. */
  Generador.prototype.saltar = function (tCorte) {
    this.cola = this.cola.filter(function (e) {
      return e.t < tCorte;
    });
    for (const e of this.cola) {
      if (e.t + e.dur > tCorte) e.dur = Math.max(0.05, tCorte - e.t);
    }
    this.t = tCorte;
    this.seccion = null;
  };

  // ------------------------------------------------------------ arreglo


  // El resto de los métodos vive en módulos por tema, que se enchufan al prototipo.
  Object.assign(
    Generador.prototype,
    metodosSecciones,
    metodosFrases,
    metodosMelodia,
    metodosVariacion,
    metodosArreglo
  );

  // Versión de la composición: sube cuando un cambio hace que una misma semilla suene distinta.
  // Los favoritos la guardan para avisar si se tocan con otro compositor.
  const VERSION = 2;

  const API = {
    VERSION: VERSION,
    Generador: Generador,
    ESTILOS: ESTILOS,
    crearAzar: crearAzar,
    semillaDeTexto: semillaDeTexto,
    entrenar: entrenar,
    conducir: conducir,
    eventosDeMidi: eventosDeMidi,
    GRADO_MIN: GRADO_MIN,
    GRADO_MAX: GRADO_MAX,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.Generador = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
