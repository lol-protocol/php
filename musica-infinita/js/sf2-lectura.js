/*
 * SoundFont: Lectura del archivo .sf2/.sf3: bloques, presets, instrumentos y muestras.
 *
 * Navegador y Node. sf2.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { G, N_GEN, MUESTRA_ROM, MUESTRA_OGG, porOmision, NO_ADITIVOS } = enNode ? require('./sf2-generadores.js') : raiz.Sf2Generadores;
  const { id4, nombre20, nombre20Largo, interseccion } = enNode ? require('./sf2-bytes.js') : raiz.Sf2Bytes;
  const { mezclarMods } = enNode ? require('./sf2-moduladores.js') : raiz.Sf2Moduladores;
  const { aBytes } = enNode ? require('./utilidades.js') : raiz.Utilidades;

  /** Lee una SoundFont. Lanza un Error con un mensaje claro si el archivo no lo es, está incompleto o está dañado. */
  function leer(datos) {
    const b = aBytes(datos);
    try {
      return leerBytes(b);
    } catch (e) {
      // un archivo dañado puede hacer que el lector se salga de sus límites: se dice como lo que es
      if (e instanceof RangeError || e instanceof TypeError) throw new Error('La SoundFont está dañada o incompleta', { cause: e });
      throw e;
    }
  }

  const TROZOS_OBLIGATORIOS = ['smpl', 'phdr', 'pbag', 'pgen', 'inst', 'ibag', 'igen', 'shdr'];

  /** Recorre las tres listas del archivo (INFO, sdta y pdta): da la información general y dónde está cada trozo. */
  function leerTrozos(b, dv) {
    const trozos = {};
    const info = { version: 2 };
    let pos = 12;
    const fin = Math.min(b.length, 8 + dv.getUint32(4, true));
    while (pos + 8 <= fin) {
      const id = id4(b, pos);
      const largo = dv.getUint32(pos + 4, true);
      if (id === 'LIST') {
        const tipo = id4(b, pos + 8);
        let p = pos + 12;
        const finLista = Math.min(b.length, pos + 8 + largo);
        while (p + 8 <= finLista) {
          const sid = id4(b, p);
          const sl = dv.getUint32(p + 4, true);
          // un bloque que dice medir más de lo que queda del archivo: la descarga se cortó o el archivo está dañado
          if (p + 8 + sl > b.length) throw new Error('La SoundFont está incompleta o dañada: el bloque «' + sid + '» pasa del final del archivo (¿una descarga cortada?)');
          if (tipo === 'INFO') {
            if (sid === 'ifil' && sl >= 4) info.version = dv.getUint16(p + 8, true);
            if (sid === 'INAM') info.nombre = nombre20Largo(b, p + 8, sl);
            if (sid === 'ICOP') info.copyright = nombre20Largo(b, p + 8, sl);
          } else {
            trozos[sid] = { pos: p + 8, largo: sl };
          }
          p += 8 + sl + (sl & 1);
        }
      }
      pos += 8 + largo + (largo & 1);
    }
    for (const req of TROZOS_OBLIGATORIOS) {
      if (!trozos[req]) throw new Error('SoundFont incompleta: falta el trozo ' + req);
    }
    return { trozos: trozos, info: info };
  }

  /** Lee las tablas de la lista pdta: cada trozo es una sucesión de registros de tamaño fijo. */
  function leerTablas(b, dv, trozos) {
    function registros(t, tam, fn) {
      const out = [];
      if (!trozos[t]) return out;
      const n = Math.floor(trozos[t].largo / tam);
      for (let i = 0; i < n; i++) out.push(fn(trozos[t].pos + i * tam));
      return out;
    }
    const bagDe = function (p) { return { gen: dv.getUint16(p, true), mod: dv.getUint16(p + 2, true) }; };
    const genDe = function (p) { return { op: dv.getUint16(p, true), lo: b[p + 2], hi: b[p + 3], v: dv.getInt16(p + 2, true) }; };
    const modDe = function (p) {
      return { src: dv.getUint16(p, true), dest: dv.getUint16(p + 2, true), cant: dv.getInt16(p + 4, true), amtSrc: dv.getUint16(p + 6, true), trans: dv.getUint16(p + 8, true) };
    };
    return {
      phdr: registros('phdr', 38, function (p) {
        return { nombre: nombre20(b, p), programa: dv.getUint16(p + 20, true), banco: dv.getUint16(p + 22, true), bag: dv.getUint16(p + 24, true) };
      }),
      pbag: registros('pbag', 4, bagDe),
      pmod: registros('pmod', 10, modDe),
      pgen: registros('pgen', 4, genDe),
      inst: registros('inst', 22, function (p) { return { nombre: nombre20(b, p), bag: dv.getUint16(p + 20, true) }; }),
      ibag: registros('ibag', 4, bagDe),
      imod: registros('imod', 10, modDe),
      igen: registros('igen', 4, genDe),
      shdr: registros('shdr', 46, function (p) {
        return {
          nombre: nombre20(b, p),
          inicio: dv.getUint32(p + 20, true),
          fin: dv.getUint32(p + 24, true),
          loopIni: dv.getUint32(p + 28, true),
          loopFin: dv.getUint32(p + 32, true),
          frecuencia: dv.getUint32(p + 36, true),
          tono: b[p + 40],
          correccion: dv.getInt8(p + 41),
          tipo: dv.getUint16(p + 44, true),
        };
      }),
    };
  }

  /**
   * Las muestras. SoundFont 2: PCM de 16 bits (y los 8 bits bajos de sm24, si están).
   * SoundFont 3: las muestras son trozos de Ogg Vorbis de este mismo bloque, en bytes.
   */
  function leerMuestras(b, dv, trozos, info, shdr) {
    const smpl = trozos.smpl;
    const hayOgg = info.version >= 3 || shdr.some(function (m) { return (m.tipo & MUESTRA_OGG) !== 0; });
    if (hayOgg) return { hayOgg: true, muestras16: null, sm24: null, crudo: b.subarray(smpl.pos, smpl.pos + smpl.largo) };
    const muestras16 = new Int16Array(smpl.largo >> 1);
    for (let i = 0; i < muestras16.length; i++) muestras16[i] = dv.getInt16(smpl.pos + i * 2, true);
    const sm24 = trozos.sm24 && trozos.sm24.largo >= muestras16.length ? b.subarray(trozos.sm24.pos, trozos.sm24.pos + muestras16.length) : null;
    return { hayOgg: false, muestras16: muestras16, sm24: sm24, crudo: null };
  }

  /** Zonas: cada una es una lista de generadores y de moduladores. La primera puede ser global. */
  function zonas(bags, gens, mods, desde, hasta, opFinal) {
    const out = [];
    for (let z = desde; z < hasta; z++) {
      const g0 = bags[z].gen;
      const g1 = z + 1 < bags.length ? bags[z + 1].gen : gens.length;
      const m0 = bags[z].mod;
      const m1 = z + 1 < bags.length ? bags[z + 1].mod : mods.length;
      const zona = { gens: new Map(), mods: mods.slice(m0, m1).map(function (m) { return Object.assign({}, m); }), rangoTeclas: [0, 127], rangoVel: [0, 127], final: null };
      // los moduladores enlazados apuntan al índice de otro de la misma zona: se guarda el objeto
      for (const m of zona.mods) if (m.dest & 0x8000) m.destMod = zona.mods[m.dest & 0x7fff] || null;
      for (let k = g0; k < g1 && k < gens.length; k++) {
        const g = gens[k];
        if (g.op === G.keyRange) zona.rangoTeclas = [g.lo, g.hi];
        else if (g.op === G.velRange) zona.rangoVel = [g.lo, g.hi];
        else if (g.op === opFinal) zona.final = g.v & 0xffff;
        else zona.gens.set(g.op, g.v);
      }
      out.push(zona);
    }
    return out;
  }

  /** Separa la zona global (la primera, si no apunta a nada) de las zonas locales (las que sí apuntan). */
  function separarZonas(zs) {
    let global = null;
    const locales = [];
    zs.forEach(function (z, k) {
      if (z.final == null) {
        if (k === 0) global = z;
      } else locales.push(z);
    });
    return { global: global, locales: locales };
  }

  function armarInstrumentos(t) {
    const instrumentos = [];
    for (let i = 0; i + 1 < t.inst.length; i++) {
      const { global, locales } = separarZonas(zonas(t.ibag, t.igen, t.imod, t.inst[i].bag, t.inst[i + 1].bag, G.sampleID));
      instrumentos.push({ nombre: t.inst[i].nombre, global: global, zonas: locales });
    }
    return instrumentos;
  }

  /** Las regiones de una zona de preset: cada zona del instrumento al que apunta, con sus rangos y valores mezclados. */
  function regionesDeZona(pz, global, ins, shdr) {
    const regiones = [];
    const pk = interseccion(pz.rangoTeclas, global ? global.rangoTeclas : [0, 127]);
    const pv = interseccion(pz.rangoVel, global ? global.rangoVel : [0, 127]);
    for (const iz of ins.zonas) {
      const rk = interseccion(pk, interseccion(iz.rangoTeclas, ins.global ? ins.global.rangoTeclas : [0, 127]));
      const rv = interseccion(pv, interseccion(iz.rangoVel, ins.global ? ins.global.rangoVel : [0, 127]));
      if (!rk || !rv) continue;
      const g = porOmision();
      if (ins.global) ins.global.gens.forEach(function (v, op) { if (op < N_GEN) g[op] = v; });
      iz.gens.forEach(function (v, op) { if (op < N_GEN) g[op] = v; });
      // del preset: valores relativos que se suman (el local reemplaza al global)
      const suma = new Map();
      if (global) global.gens.forEach(function (v, op) { suma.set(op, v); });
      pz.gens.forEach(function (v, op) { suma.set(op, v); });
      suma.forEach(function (v, op) {
        if (op < N_GEN && !NO_ADITIVOS.has(op)) g[op] += v;
      });
      const m = shdr[iz.final];
      if (!m || m.tipo & MUESTRA_ROM) continue; // muestras en ROM: no están en el archivo
      regiones.push({
        teclas: rk,
        vel: rv,
        gens: g,
        muestra: iz.final,
        mods: mezclarMods(ins.global && ins.global.mods, iz.mods),
        modsPreset: mezclarMods(global && global.mods, pz.mods),
      });
    }
    return regiones;
  }

  function armarPresets(t, instrumentos) {
    const presets = new Map();
    for (let i = 0; i + 1 < t.phdr.length; i++) {
      const h = t.phdr[i];
      const { global, locales } = separarZonas(zonas(t.pbag, t.pgen, t.pmod, h.bag, t.phdr[i + 1].bag, G.instrument));
      const regiones = [];
      for (const pz of locales) {
        const ins = instrumentos[pz.final];
        if (ins) for (const r of regionesDeZona(pz, global, ins, t.shdr)) regiones.push(r);
      }
      presets.set(h.banco + ':' + h.programa, { nombre: h.nombre, banco: h.banco, programa: h.programa, regiones: regiones });
    }
    return presets;
  }

  function leerBytes(b) {
    if (b.length < 12) throw new Error('No es una SoundFont (el archivo es demasiado corto)');
    const dv = new DataView(b.buffer, b.byteOffset, b.byteLength);
    if (id4(b, 0) !== 'RIFF' || id4(b, 8) !== 'sfbk') throw new Error('No es una SoundFont (falta RIFF sfbk)');
    const { trozos, info } = leerTrozos(b, dv);
    const tablas = leerTablas(b, dv, trozos);
    const m = leerMuestras(b, dv, trozos, info, tablas.shdr);
    return {
      info: info,
      esSf3: m.hayOgg,
      presets: armarPresets(tablas, armarInstrumentos(tablas)),
      muestras: tablas.shdr,
      datos16: m.muestras16,
      datos24: m.sm24,
      crudo: m.crudo,
      _cache: new Map(),
      _decod: new Map(),
      _pendientes: new Map(),
    };
  }

  const API = {
    leer: leer,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.Sf2Lectura = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
