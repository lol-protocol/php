/*
 * Secciones y bloques del generador.
 * Decide la forma de cada sección (tonalidad, tempo, estilo, compás), de qué canción se ancla
 * y qué material va en cada bloque; el material lo piden a generador-frases.js, generador-melodia.js y generador-variacion.js
 * y lo pasa a generador-arreglo.js.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const T = enNode ? require('./teoria.js') : raiz.Teoria;
  const { ESTILOS } = enNode ? require('./estilos.js') : raiz.Estilos;
  const { MODOS_COLOR } = enNode ? require('./progresiones.js') : raiz.Progresiones;
  const { acotar } = enNode ? require('./comun.js') : raiz.Comun;

  /** Métodos que generador.js añade al prototipo de Generador. */
  const metodos = {
    nuevaSeccion: function () {
      const az = this.azar;
      const previa = this.seccion;
      this.numSeccion++;

      // ¿De qué canción se ancla? (su modo, compás y tempo guían la sección)
      const ancla = this.canciones.length ? this.elegirCancion(previa && previa.ancla) : null;

      // tonalidad: la primera, la de la canción; después, modula de a poco
      let tonica;
      let modo = ancla ? ancla.modo : 'mayor';
      if (!previa) {
        tonica = ancla ? ancla.tonica : 0;
      } else {
        const r = az.num();
        tonica = previa.tonica;
        if (r < 0.35) {
          // misma tónica
        } else if (r < 0.5) {
          // relativa
          if (previa.modo === 'mayor') {
            tonica = previa.tonica + 9;
            modo = 'menor';
          } else {
            tonica = previa.tonica + 3;
            modo = 'mayor';
          }
        } else if (r < 0.65) tonica = previa.tonica + 7;
        else if (r < 0.8) tonica = previa.tonica + 5;
        else if (r < 0.93) tonica = previa.tonica + 2;
        else tonica = previa.tonica + 1;
        tonica = T.mod(tonica, 12);
      }

      let estilo = this.estiloFijo;
      if (!estilo) {
        const nombres = Object.keys(ESTILOS);
        estilo = previa && az.prob(0.6) ? previa.estilo : az.elegir(nombres);
      }
      const E = ESTILOS[estilo] || ESTILOS.ambiente;

      const bpmBase = ancla ? ancla.bpm : 96;
      let bpm = acotar(bpmBase * E.tempo * az.entre(0.94, 1.06), 56, 150);
      if (previa) bpm = previa.bpm + (bpm - previa.bpm) * 0.5; // sin saltos bruscos
      bpm *= this.tempoFactor;

      let pulsosCompas = ancla && ancla.pulsosCompas === 3 ? 3 : 4;
      if (previa && az.prob(this.cambiosCompas)) pulsosCompas = previa.pulsosCompas === 3 ? 4 : 3;

      // color modal para las frases libres, y contramelodía
      const modoColor = this.colorModal > 0 && az.prob(this.colorModal) ? az.elegir(MODOS_COLOR[modo] || MODOS_COLOR.mayor) : null;
      const probContra = Math.min(1, ((E.contraProb || 0) * this.contra) / 0.6);
      const conContra = this.contra > 0 && E.contra && az.prob(probContra);
      const contraTipo = az.elegir(['terceras', 'respuesta']);

      const arpegio = az.elegir(E.arpegio);
      const sec = {
        numero: this.numSeccion,
        inicio: this.t,
        tonica: tonica,
        modo: modo,
        estilo: estilo,
        bpm: Math.round(bpm * 10) / 10,
        pulsosCompas: pulsosCompas,
        ancla: ancla,
        voces: {
          melodia: az.elegir(E.melodia),
          acordes: az.elegir(E.acordes),
          bajo: az.elegir(E.bajo),
          arpegio: arpegio,
          contra: conContra ? { programa: az.elegir(E.contra) } : null,
          bateria: E.bateria,
        },
        modoColor: modoColor,
        contraTipo: contraTipo,
        septimas: E.septimas,
        dominante7: !!E.dominante7,
        swing: E.swing || 0,
        forma: az.elegir([['A', 'A2', 'B', 'A'], ['A', 'B', 'A', 'B2'], ['A', 'B', 'C', 'A'], ['A', 'A2', 'B', 'B2', 'A'], ['A', 'B', 'A2', 'C', 'A']]),
        materiales: {},
        paso: 0,
        siguienteFrase: null,
      };
      this.seccion = sec;
      return sec;
    },

    elegirCancion: function (previa) {
      const az = this.azar;
      if (previa && this.canciones.indexOf(previa) >= 0 && az.prob(0.45)) return previa;
      const pesos = new Map();
      for (const c of this.canciones) pesos.set(c, c.peso == null ? 1 : c.peso);
      return az.ponderado(pesos) || this.canciones[0];
    },

    generarBloque: function () {
      if (!this.seccion || this.seccion.paso >= this.seccion.forma.length) this.nuevaSeccion();
      const sec = this.seccion;
      const etiqueta = sec.forma[sec.paso];
      const base = etiqueta.charAt(0);
      const esUltimo = sec.paso === sec.forma.length - 1;
      let mat = sec.materiales[etiqueta];
      // cadencia que pide este lugar de la forma: la primera de cada pareja queda abierta
      // (semicadencia), la última de la sección cierra, las demás dependen del azar
      const cadencia = esUltimo ? 'autentica' : sec.paso % 2 === 0 ? 'semi' : this.azar.elegir(['autentica', 'plagal', 'libre', 'libre']);
      if (!mat) {
        if (etiqueta.length > 1 && sec.materiales[base]) {
          mat = this.variar(sec.materiales[base], Math.max(0.35, this.variacion), sec);
        } else {
          mat = this.azar.prob(this.fidelidad) && this.canciones.length ? this.cita(sec) : this.fraseLibre(sec, cadencia);
        }
        sec.materiales[etiqueta] = mat;
      }
      // un material que se repite al final tiene que cerrar aunque la primera vez quedara abierto
      if (esUltimo && mat.tipo === 'libre' && (mat.cadencia !== 'autentica' || mat.variado)) mat = this.cerrar(mat);
      sec.paso++;
      this.realizar(mat, sec, esUltimo);
    },
  };

  const API = { metodos: metodos };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.GeneradorSecciones = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
