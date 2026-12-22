/*
 * Teoría musical: nombres de notas, escalas, perfiles de tonalidad y detección de la tonalidad.
 *
 * Navegador y Node. teoria.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;

  const NOMBRES = ['do', 'do♯', 're', 'mi♭', 'mi', 'fa', 'fa♯', 'sol', 'la♭', 'la', 'si♭', 'si'];

  const ESCALAS = {
    mayor: [0, 2, 4, 5, 7, 9, 11],
    menor: [0, 2, 3, 5, 7, 8, 10],
    dorica: [0, 2, 3, 5, 7, 9, 10],
    mixolidia: [0, 2, 4, 5, 7, 9, 10],
    lidia: [0, 2, 4, 6, 7, 9, 11],
    frigia: [0, 1, 3, 5, 7, 8, 10],
  };

  // Perfiles de Krumhansl y Kessler (1982): cuánto "pertenece" cada grado a la tonalidad.
  const PERFIL_MAYOR = [6.35, 2.23, 3.48, 2.33, 4.38, 4.09, 2.52, 5.19, 2.39, 3.66, 2.29, 2.88];

  const PERFIL_MENOR = [6.33, 2.68, 3.52, 5.38, 2.6, 3.53, 2.54, 4.75, 3.98, 2.69, 3.34, 3.17];

  function mod(a, n) {
    return ((a % n) + n) % n;
  }

  function nombreNota(nota) {
    return NOMBRES[mod(nota, 12)] + (Math.floor(nota / 12) - 1);
  }

  function nombreTonalidad(tonica, modo) {
    return NOMBRES[mod(tonica, 12)] + ' ' + modo;
  }

  function correlacion(a, b) {
    let ma = 0;
    let mb = 0;
    for (let i = 0; i < 12; i++) {
      ma += a[i];
      mb += b[i];
    }
    ma /= 12;
    mb /= 12;
    let num = 0;
    let da = 0;
    let db = 0;
    for (let i = 0; i < 12; i++) {
      num += (a[i] - ma) * (b[i] - mb);
      da += (a[i] - ma) * (a[i] - ma);
      db += (b[i] - mb) * (b[i] - mb);
    }
    if (da === 0 || db === 0) return 0;
    return num / Math.sqrt(da * db);
  }

  /** Histograma de clases de altura, ponderado por duración. notas: [{nota, dur}] */
  function histograma(notas) {
    const h = new Array(12).fill(0);
    for (const n of notas) h[mod(n.nota, 12)] += n.dur > 0 ? n.dur : 1;
    return h;
  }

  /**
   * Tonalidad por el algoritmo de Krumhansl-Schmuckler, con una ayuda: casi todas las
   * canciones terminan (y muchas empiezan) en la tónica, así que la nota más grave del
   * último ataque y la del primero suman a su tonalidad. Sin esa ayuda, una melodía en do
   * mayor con mucho sol en el bajo sale en sol mayor.
   * pistas = {final: clase de altura, inicial: clase de altura} (opcionales).
   */
  function detectarTonalidad(notas, pistas) {
    const h = histograma(notas);
    pistas = pistas || {};
    let mejor = { tonica: 0, modo: 'mayor', correlacion: -2 };
    for (let t = 0; t < 12; t++) {
      const rot = new Array(12);
      for (let i = 0; i < 12; i++) rot[i] = h[mod(i + t, 12)];
      let extra = 0;
      if (pistas.final != null && mod(pistas.final, 12) === t) extra += 0.12;
      if (pistas.inicial != null && mod(pistas.inicial, 12) === t) extra += 0.05;
      const cM = correlacion(rot, PERFIL_MAYOR) + extra;
      const cm = correlacion(rot, PERFIL_MENOR) + extra;
      if (cM > mejor.correlacion) mejor = { tonica: t, modo: 'mayor', correlacion: cM };
      if (cm > mejor.correlacion) mejor = { tonica: t, modo: 'menor', correlacion: cm };
    }
    return mejor;
  }

  function escala(modo) {
    return ESCALAS[modo] || ESCALAS.mayor;
  }

  /**
   * Grado de una nota en una tonalidad: {grado, alt}. grado cuenta pasos diatónicos desde
   * la tónica de la octava 4 (grado 0 = tónica en 60..71, 7 = tónica una octava arriba,
   * -1 = séptimo grado de abajo). alt es -1, 0 o +1 si la nota está fuera de la escala.
   */
  function gradoDe(nota, tonica, modo) {
    const esc = escala(modo);
    const rel = nota - (60 + mod(tonica, 12));
    const oct = Math.floor(rel / 12);
    const pc = mod(rel, 12);
    const i = esc.indexOf(pc);
    if (i >= 0) return { grado: oct * 7 + i, alt: 0 };
    // fuera de la escala: se toma el grado de abajo con alteración +1 (o el de arriba con -1
    // si así queda más cerca, como en la menor el si♮ = 7.º grado elevado)
    for (let k = 0; k < 7; k++) {
      if (esc[k] === pc - 1) return { grado: oct * 7 + k, alt: 1 };
    }
    for (let k = 0; k < 7; k++) {
      if (esc[k] === pc + 1) return { grado: oct * 7 + k, alt: -1 };
    }
    return { grado: oct * 7, alt: pc }; // no debería pasar con escalas de 7 notas
  }

  function notaDeGrado(grado, alt, tonica, modo) {
    const esc = escala(modo);
    const oct = Math.floor(grado / 7);
    const i = mod(grado, 7);
    return 60 + mod(tonica, 12) + oct * 12 + esc[i] + (alt || 0);
  }

  const API = {
    NOMBRES: NOMBRES,
    ESCALAS: ESCALAS,
    mod: mod,
    nombreNota: nombreNota,
    nombreTonalidad: nombreTonalidad,
    histograma: histograma,
    detectarTonalidad: detectarTonalidad,
    escala: escala,
    gradoDe: gradoDe,
    notaDeGrado: notaDeGrado,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.TeoriaEscalas = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
