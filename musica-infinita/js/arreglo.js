/*
 * Arreglo: convierte un material en eventos de las cinco voces.
 * Pone en la cola de Generador melodía, acordes, bajo, arpegio, contramelodía y batería.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const T = enNode ? require('./teoria.js') : raiz.Teoria;
  const { ESTILOS } = enNode ? require('./estilos.js') : raiz.Estilos;
  const { BATERIAS, VEL_BATERIA, SUAVIDAD_BATERIA } = enNode ? require('./baterias.js') : raiz.Baterias;
  const { ROTULO_MODO } = enNode ? require('./progresiones.js') : raiz.Progresiones;
  const { patronAcordes, patronBajo, patronArpegio } = enNode ? require('./patrones.js') : raiz.Patrones;
  const { esTiempoFuerte, conducir } = enNode ? require('./voces.js') : raiz.Voces;
  const { CANAL_BATERIA, acotar } = enNode ? require('./utilidades.js') : raiz.Utilidades;

  const CANAL = { melodia: 0, acordes: 1, bajo: 2, arpegio: 3, contra: 4, bateria: CANAL_BATERIA };

  /**
   * Crea la función que pone una nota en la cola del generador: calcula su momento (con swing y
   * humanización), su duración y su velocidad. `p` y `durP` van en pulsos desde el inicio de la sección.
   */
  function crearEmisor(gen, sec, t0, seg) {
    const az = gen.azar;
    const swing = sec.swing;
    function tiempo(p) {
      // swing: las corcheas a contratiempo se atrasan
      if (swing && Math.abs(T.mod(p, 1) - 0.5) < 1e-6) p += swing * (1 / 6);
      return t0 + p * seg;
    }
    function hum(x) {
      return gen.humanizar ? x + az.entre(-0.008, 0.008) : x;
    }
    function velo(v) {
      v = gen.humanizar ? v + az.entre(-6, 6) : v;
      return acotar(Math.round(v), 1, 127);
    }
    return function emitir(voz, programa, nota, p, durP, vel) {
      // una melodía de rango enorme (de un MIDI con un glissando, o dañado) puede salirse de las 88 teclas
      // del piano: la nota se pliega por octavas (la batería no, que sus notas son otra cosa)
      if (voz !== 'bateria') {
        if (nota > 108) nota -= 12 * Math.ceil((nota - 108) / 12);
        else if (nota < 21) nota += 12 * Math.ceil((21 - nota) / 12);
      }
      gen.cola.push({
        t: Math.max(t0, hum(tiempo(p))),
        dur: Math.max(0.04, durP * seg),
        nota: nota,
        vel: velo(vel),
        voz: voz,
        canal: CANAL[voz],
        programa: programa,
      });
    };
  }

  /** El evento de información que usa la pantalla: qué suena en esta sección. */
  function emitirInfo(gen, mat, sec, modoBloque, t0, seg) {
    gen.cola.push({
      t: t0,
      dur: mat.pulsos * seg,
      tipo: 'info',
      seccion: sec.numero,
      estilo: ESTILOS[sec.estilo].nombre,
      tonalidad: T.NOMBRES[T.mod(sec.tonica, 12)] + ' ' + (ROTULO_MODO[modoBloque] || modoBloque),
      modo: modoBloque,
      compas: sec.pulsosCompas + '/4',
      cadencia: mat.cadencia || null,
      contra: !!sec.voces.contra,
      bpm: sec.bpm,
      material: mat.tipo,
      cancion: mat.cancion || null,
      frase: mat.frase || null,
      variado: !!mat.variado,
      acordes: mat.acordes.map(function (a) { return T.nombreAcorde(sec.tonica + a.raizRel, a.tipo); }),
    });
  }

  function emitirMelodia(emitir, mat, sec, modoBloque) {
    const pm = sec.voces.melodia;
    const n = mat.notas.length;
    for (let i = 0; i < n; i++) {
      const m = mat.notas[i];
      const nota = T.notaDeGrado(m.g, m.alt, sec.tonica, modoBloque);
      // en menor, la sensible sube en las cadencias que van a la dominante
      const arco = 0.85 + 0.25 * Math.sin((Math.PI * i) / Math.max(1, n - 1));
      const acento = esTiempoFuerte(m.inicio, sec.pulsosCompas) ? 8 : 0;
      emitir('melodia', pm, nota, m.inicio, m.dur, Math.min(118, (m.vel || 90) * arco + acento));
    }
  }

  /** Acordes, bajo y arpegio: por cada acorde del material, con las voces conducidas con el menor salto. */
  function emitirArmonia(gen, emitir, mat, sec) {
    const az = gen.azar;
    const pc = sec.pulsosCompas;
    for (const a of mat.acordes) {
      let tipo = a.tipo;
      if (sec.septimas && az.prob(sec.septimas)) tipo = tipo === 'M' ? (a.raizRel === 7 || sec.dominante7 ? '7' : 'maj7') : tipo === 'm' ? 'm7' : tipo;
      const raizPc = T.mod(sec.tonica + a.raizRel, 12);
      const pcs = T.notasAcorde(raizPc, tipo);
      gen.voicing = conducir(gen.voicing, pcs);
      const v = gen.voicing;
      const ac = sec.voces.acordes;
      if (ac) patronAcordes(ac, v, a, pc, emitir);
      const bj = sec.voces.bajo;
      if (bj) patronBajo(bj, raizPc, pcs, a, pc, emitir);
      const ar = sec.voces.arpegio;
      if (ar) patronArpegio(ar, v, a, pc, emitir);
    }
  }

  /** La batería del estilo, compás por compás; la última sección cierra con un relleno de toms. */
  function emitirBateria(gen, emitir, mat, sec, esUltimo) {
    const az = gen.azar;
    const pc = sec.pulsosCompas;
    const pat = BATERIAS[sec.voces.bateria][pc === 3 ? 3 : 4];
    const pasos = pc === 3 ? 12 : 16;
    const compases = Math.round(mat.pulsos / pc);
    const suave = SUAVIDAD_BATERIA[sec.voces.bateria] || 1;
    for (let k = 0; k < compases; k++) {
      const relleno = esUltimo && k === compases - 1;
      for (const nota in pat) {
        const s = pat[nota];
        for (let i = 0; i < pasos; i++) {
          if (relleno && i >= pasos / 2 && nota !== '36') continue;
          if (s.charAt(i) !== 'x') continue;
          emitir('bateria', 0, Number(nota), k * pc + i / 4, 0.25, VEL_BATERIA[nota] * suave * (i % 4 === 0 ? 1 : 0.85));
        }
      }
      if (relleno) {
        for (let i = pasos / 2; i < pasos; i++) {
          emitir('bateria', 0, i < pasos - 4 ? 38 : az.elegir([45, 47, 50]), k * pc + i / 4, 0.25, (60 + (i - pasos / 2) * 6) * suave);
        }
      }
      if (k === 0 && sec.paso === 1) emitir('bateria', 0, 49, 0, 1, VEL_BATERIA[49] * suave);
    }
  }

  /** Métodos que generador.js añade al prototipo de Generador. */
  const metodos = {
    /** Convierte un material en eventos de las cinco voces y los pone en la cola. */
    realizar: function (mat, sec, esUltimo) {
      const seg = 60 / sec.bpm;
      const t0 = this.t;
      const emitir = crearEmisor(this, sec, t0, seg);
      const modoBloque = mat.modo || sec.modo;

      emitirInfo(this, mat, sec, modoBloque, t0, seg);
      emitirMelodia(emitir, mat, sec, modoBloque);
      if (sec.voces.contra) {
        for (const m of this.contramelodia(mat, sec, modoBloque)) {
          emitir('contra', sec.voces.contra.programa, T.notaDeGrado(m.g, m.alt, sec.tonica, modoBloque), m.inicio, m.dur, m.vel);
        }
      }
      emitirArmonia(this, emitir, mat, sec);
      if (sec.voces.bateria) emitirBateria(this, emitir, mat, sec, esUltimo);

      this.t = t0 + mat.pulsos * seg;
    },
  };

  const API = { metodos: metodos };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.Arreglo = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
