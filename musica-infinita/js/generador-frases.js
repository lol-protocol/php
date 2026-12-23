/*
 * Materiales de un bloque: citas, frases libres, progresiones y cadencias.
 * Una cita toma una frase real de una canción; una frase libre combina una progresión
 * (progresion) con una melodía de Markov (generador-melodia.js).
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const T = enNode ? require('./teoria.js') : raiz.Teoria;
  const { PROGRESIONES_MODALES, CADENCIAS, PROGRESIONES } = enNode ? require('./progresiones.js') : raiz.Progresiones;
  const { cercaDeTonica, centrar } = enNode ? require('./voces.js') : raiz.Voces;
  const { simplificarTipo } = enNode ? require('./generador-modelo.js') : raiz.GeneradorModelo;
  const { acotar } = enNode ? require('./comun.js') : raiz.Comun;

  /** Pone la cadencia en los últimos acordes de una lista de {raizRel, tipo}. */
  function aplicarCadencia(acordes, modo, cadencia) {
    const n = acordes.length;
    const poner = function (i, tok) {
      if (i < 0 || i >= n) return;
      const p = tok.split(':');
      acordes[i].raizRel = Number(p[0]);
      acordes[i].tipo = p[1];
    };
    if (cadencia === 'semi') {
      poner(n - 1, CADENCIAS.semi[modo] || CADENCIAS.semi.mayor);
    } else if (cadencia === 'autentica' || cadencia === 'plagal') {
      const par = (CADENCIAS[cadencia][modo] || CADENCIAS[cadencia].mayor);
      poner(n - 2, par[0]);
      poner(n - 1, par[1]);
    }
    return acordes;
  }

  /** Métodos que generador.js añade al prototipo de Generador. */
  const metodos = {
    /** Una frase real de una canción, con sus acordes, en grados y pulsos relativos. */
    cita: function (sec) {
      const az = this.azar;
      let c = sec.ancla && az.prob(0.75) ? sec.ancla : az.elegir(this.canciones);
      // con el compás de la sección: si la canción elegida es de otro, se busca una del mismo
      const compasDe = function (x) { return x.pulsosCompas === 3 ? 3 : 4; };
      if (compasDe(c) !== sec.pulsosCompas) {
        const iguales = this.canciones.filter(function (x) { return compasDe(x) === sec.pulsosCompas; });
        if (iguales.length && az.prob(0.85)) c = az.elegir(iguales);
      }
      // seguir la canción en orden la hace reconocible; a veces salta a otra frase
      let fi;
      if (sec.siguienteFrase && sec.siguienteFrase.cancion === c && az.prob(0.7)) fi = sec.siguienteFrase.indice;
      else fi = az.entero(0, c.frases.length - 1);
      fi = fi % c.frases.length;
      sec.siguienteFrase = { cancion: c, indice: fi + 1 };
      const f = c.frases[fi];
      const pc = sec.pulsosCompas;
      const pcOrig = c.pulsosCompas || 4;
      // conserva la posición dentro del compás (anacrusas)
      const desfase = T.mod(f.inicio, pcOrig) % pc;
      const inicioBloque = f.inicio - desfase;
      let pulsos = Math.ceil((desfase + f.pulsos) / pc) * pc;
      pulsos = acotar(pulsos, 2 * pc, 6 * pc);
      const notas = [];
      for (let i = f.desde; i < f.hasta; i++) {
        const m = c.melodia[i];
        const ini = m.inicio - inicioBloque;
        if (ini >= pulsos) break;
        notas.push({ inicio: ini, dur: Math.min(m.dur, pulsos - ini), g: m.g, alt: m.alt, vel: m.vel || 90 });
      }
      // centra la frase en el rango
      centrar(notas);
      const acordes = [];
      for (const a of c.acordes) {
        const ini = Math.max(a.inicio, inicioBloque);
        const fin = Math.min(a.inicio + a.pulsos, inicioBloque + pulsos);
        if (fin <= ini) continue;
        acordes.push({ inicio: ini - inicioBloque, pulsos: fin - ini, raizRel: a.raizRel, tipo: simplificarTipo(a.tipo) });
      }
      if (!acordes.length || acordes[0].inicio > 0) {
        acordes.unshift({ inicio: 0, pulsos: acordes.length ? acordes[0].inicio : pulsos, raizRel: 0, tipo: sec.modo === 'menor' ? 'm' : 'M' });
      }
      let mat = { tipo: 'cita', modo: sec.modo, cancion: c.nombre, frase: fi + 1, pulsos: pulsos, notas: notas, acordes: acordes };
      if (this.variacion > 0 && az.prob(this.variacion)) mat = this.variar(mat, this.variacion * 0.6, sec);
      return mat;
    },

    /** Una frase nueva: progresión de la cadena armónica y melodía de la melódica. */
    fraseLibre: function (sec, cadencia) {
      const az = this.azar;
      const pc = sec.pulsosCompas;
      const modo = sec.modoColor || sec.modo;
      const compases = az.prob(0.75) ? 4 : 2;
      const pulsos = compases * pc;
      const cad = cadencia || 'libre';
      const acordes = this.progresion(sec, pulsos, modo, cad);
      const notas = this.melodiaMarkov(sec, pulsos, acordes, modo, cad);
      return { tipo: 'libre', modo: modo, cadencia: cad, pulsos: pulsos, notas: notas, acordes: acordes };
    },

    progresion: function (sec, pulsos, modo, cadencia) {
      const az = this.azar;
      modo = modo || sec.modo;
      const modal = !!PROGRESIONES_MODALES[modo];
      const cad = modal ? null : this.modelo.armonico[modo] && this.modelo.armonico[modo].size ? this.modelo.armonico[modo] : this.modelo.armonico[modo === 'mayor' ? 'menor' : 'mayor'];
      const pc = sec.pulsosCompas;
      // ritmo armónico: un acorde por compás, o dos
      const porCompas = pc === 4 && az.prob(0.35) ? 2 : 1;
      const dur = pc / porCompas;
      const n = Math.round(pulsos / dur);
      const toks = [];
      if (cad && cad.size > 2 && az.prob(0.85)) {
        const hist = ['^'];
        for (let i = 0; i < n; i++) {
          let opciones = null;
          for (let o = 2; o >= 1 && !opciones; o--) {
            if (hist.length >= o) opciones = cad.get(hist.slice(-o).join(','));
          }
          if (!opciones) opciones = cad.get('^');
          const t = az.ponderado(opciones);
          toks.push(t);
          hist.push(t);
        }
      } else {
        const prog = az.elegir(PROGRESIONES_MODALES[modo] || PROGRESIONES[modo] || PROGRESIONES.mayor);
        for (let i = 0; i < n; i++) toks.push(prog[i % prog.length]);
      }
      const acordes = toks.map(function (t, i) {
        const p = t.split(':');
        return { inicio: i * dur, pulsos: dur, raizRel: Number(p[0]), tipo: p[1] };
      });
      return aplicarCadencia(acordes, modo, cadencia);
    },

    /** Copia de un material de frase libre que cierra con cadencia auténtica y cae sobre la tónica. */
    cerrar: function (mat) {
      const modo = mat.modo;
      const acordes = mat.acordes.map(function (a) { return Object.assign({}, a); });
      aplicarCadencia(acordes, modo, 'autentica');
      const notas = mat.notas.map(function (x) { return Object.assign({}, x); });
      if (notas.length) {
        const ult = notas[notas.length - 1];
        ult.g = cercaDeTonica(ult.g);
        ult.alt = 0;
        ult.dur = Math.max(ult.dur, mat.pulsos - ult.inicio);
      }
      return Object.assign({}, mat, { acordes: acordes, notas: notas, cadencia: 'autentica' });
    },
  };

  const API = { metodos: metodos };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.GeneradorFrases = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
