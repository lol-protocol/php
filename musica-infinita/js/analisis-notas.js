/*
 * Análisis: cuantización de duraciones e inicios, y puntaje de una pista como melodía.
 *
 * Navegador y Node. analisis.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { acotar } = enNode ? require('./utilidades.js') : raiz.Utilidades;


  // Duraciones permitidas, en pulsos (negras): de semicorchea a redonda con puntillo, y tresillos.
  const DURACIONES = [0.25, 1 / 3, 0.5, 2 / 3, 0.75, 1, 1.5, 2, 3, 4, 6, 8];

  const PALABRAS_MELODIA = /melod|lead|vocal|voice|voz|canto|solo|tema|theme|sing|right|derech/i;

  function cuantizarDuracion(d) {
    let mejor = DURACIONES[0];
    let err = Infinity;
    for (const x of DURACIONES) {
      const e = Math.abs(Math.log(d / x));
      if (e < err) {
        err = e;
        mejor = x;
      }
    }
    return mejor;
  }

  // Inicio al semicorcheas o a tresillos de corchea, lo que quede más cerca.
  function cuantizarInicio(p) {
    const a = Math.round(p * 4) / 4;
    const b = Math.round(p * 3) / 3;
    return Math.abs(a - p) <= Math.abs(b - p) + 0.02 ? a : b;
  }

  function redondear(x) {
    return Math.round(x * 1000) / 1000;
  }

  /** Puntaje de "cuán melódico" es un grupo de notas (una pista y un canal). */
  function puntajeMelodia(grupo, nombrePista) {
    const ns = grupo.notas;
    if (ns.length < 6) return -Infinity;
    let suma = 0;
    let solapadas = 0;
    for (let i = 0; i < ns.length; i++) {
      suma += ns[i].nota;
      if (i > 0 && ns[i].inicioPulso < ns[i - 1].inicioPulso + ns[i - 1].durPulsos - 0.05) solapadas++;
    }
    const media = suma / ns.length;
    const polifonia = solapadas / ns.length;
    let p = 2 * (1 - polifonia);
    p += 1.5 * acotar((media - 50) / 22, 0, 1);
    p += Math.min(1, ns.length / 64);
    if (media < 48) p -= 2; // registro de bajo
    if (nombrePista && PALABRAS_MELODIA.test(nombrePista)) p += 2;
    const prog = ns[0].programa;
    if (prog >= 112) p -= 1; // efectos y percusión melódica rara
    if (prog >= 88 && prog <= 103) p -= 0.6; // pads y efectos de sintetizador
    return p;
  }

  /** Línea superior (skyline): en cada ataque, la nota más aguda, y sin solapes. */
  function lineaSuperior(notas) {
    const orden = notas.slice().sort(function (a, b) {
      return a.inicioPulso - b.inicioPulso || b.nota - a.nota;
    });
    const out = [];
    for (const n of orden) {
      const prev = out[out.length - 1];
      if (prev && n.inicioPulso - prev.inicioPulso < 0.08) {
        if (n.nota > prev.nota) out[out.length - 1] = n;
        continue;
      }
      // una nota que empieza mientras suena otra más aguda y larga es acompañamiento
      if (prev && n.inicioPulso < prev.inicioPulso + prev.durPulsos - 0.1 && n.nota < prev.nota - 4) continue;
      out.push(n);
    }
    return out;
  }

  const API = {
    cuantizarDuracion: cuantizarDuracion,
    cuantizarInicio: cuantizarInicio,
    lineaSuperior: lineaSuperior,
    DURACIONES: DURACIONES,
    redondear: redondear,
    puntajeMelodia: puntajeMelodia,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.AnalisisNotas = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
