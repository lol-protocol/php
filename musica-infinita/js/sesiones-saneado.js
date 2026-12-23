/*
 * Sesiones: Saneado y comparación de lo que viene de fuera: ajustes, canciones, pistas e identificadores.
 *
 * Lógica pura (navegador y Node), sin DOM ni almacenamiento. sesiones.js junta todas las piezas
 * y expone la API pública (ver ese archivo).
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { acotar } = enNode ? require('./comun.js') : raiz.Comun;

  const VERSION_FORMATO = 1;
  const FORMATO = 'musica-infinita-sesion';

  // Los ajustes que cambian la música (los que un favorito guarda) y sus rangos.
  const GENERACION = ['fidelidad', 'variacion', 'colorModal', 'contra', 'cambiosCompas', 'tempo', 'estilo'];
  const RANGOS = { fidelidad: [0, 1], variacion: [0, 1], colorModal: [0, 1], contra: [0, 1], cambiosCompas: [0, 1], tempo: [0.6, 1.4], volumen: [0, 1], reverb: [0, 1.2] };

  const MAX = {
    favoritos: 200,
    listas: 50,
    itemsLista: 200,
    historial: 200,
    canciones: 500,
    nombre: 60,
    semilla: 40,
    estilosPorCorrida: 8,
    citasPorCorrida: 8,
    midi: 4 * 1024 * 1024, // bytes de un MIDI importado
    midiTotal: 64 * 1024 * 1024, // bytes de todos los MIDI de una sesión importada
    texto: 120 * 1024 * 1024, // largo del archivo importado
    minutos: 120,
  };

  function limpiarTexto(s, max, porOmision) {
    // sin caracteres de control ni < > (los nombres se muestran en la interfaz)
    // eslint-disable-next-line no-control-regex
    const t = String(s == null ? '' : s).replace(/[\u0000-\u001f<>]/g, '').trim().slice(0, max);
    return t || porOmision || '';
  }

  function enRango(clave, v) {
    return acotar(v, RANGOS[clave][0], RANGOS[clave][1]);
  }

  /** Copia a[k] en out[k], dentro de su rango; si falta o no es un número, no copia nada. */
  function copiarNumero(a, k, out) {
    const v = Number(a[k]);
    if (a[k] != null && a[k] !== '' && Number.isFinite(v)) out[k] = enRango(k, v);
  }

  /**
   * Los ajustes que cambian la música, saneados: solo claves conocidas, los números dentro de
   * sus rangos y el estilo entre los permitidos (opciones.estilos) o «auto». Lo que falta o
   * no vale se omite (no se inventa).
   */
  function sanearAjustes(a, opciones) {
    const o = opciones || {};
    const out = {};
    if (!a || typeof a !== 'object') return out;
    for (const k of GENERACION) {
      if (k === 'estilo') {
        if (typeof a.estilo === 'string' && (a.estilo === 'auto' || !o.estilos || o.estilos.indexOf(a.estilo) >= 0)) out.estilo = a.estilo;
        continue;
      }
      copiarNumero(a, k, out);
    }
    return out;
  }

  /** Todos los ajustes de la aplicación (los de la música más el sonido, la visualización y la grabación). */
  function sanearAjustesApp(a, opciones) {
    const o = opciones || {};
    const out = sanearAjustes(a, o);
    if (!a || typeof a !== 'object') return out;
    for (const k of ['volumen', 'reverb']) copiarNumero(a, k, out);
    if (typeof a.modoVisual === 'string' && (!o.modos || o.modos.indexOf(a.modoVisual) >= 0)) out.modoVisual = a.modoVisual;
    if (typeof a.autoVisual === 'boolean') out.autoVisual = a.autoVisual;
    if (a.bits === '16' || a.bits === '24' || a.bits === 16 || a.bits === 24) out.bits = String(a.bits);
    if (typeof a.semilla === 'string') out.semilla = limpiarTexto(a.semilla, MAX.semilla);
    return out;
  }

  function mismosAjustes(a, b) {
    for (const k of GENERACION) {
      if (a[k] === undefined && b[k] === undefined) continue;
      if (typeof a[k] === 'number' && typeof b[k] === 'number') {
        if (Math.abs(a[k] - b[k]) > 1e-9) return false;
      } else if (a[k] !== b[k]) return false;
    }
    return true;
  }

  function mismasCanciones(a, b) {
    if (a.length !== b.length) return false;
    const x = a.slice().sort();
    const y = b.slice().sort();
    for (let i = 0; i < x.length; i++) if (x[i] !== y[i]) return false;
    return true;
  }

  function sanearCanciones(l) {
    if (!Array.isArray(l)) return [];
    const vistos = new Set();
    const out = [];
    for (const c of l) {
      if (typeof c !== 'string' || !c || c.length > 300 || vistos.has(c)) continue;
      vistos.add(c);
      out.push(c);
      if (out.length >= MAX.canciones) break;
    }
    return out;
  }

  /**
   * La pista de melodía elegida a mano en cada canción: {idDeLaCanción: clave} (la clave es `pista:canal`
   * o `todas`). Una canción que no aparece usa la melodía automática. Solo claves bien formadas.
   */
  function sanearPistas(p) {
    const out = {};
    if (!p || typeof p !== 'object' || Array.isArray(p)) return out;
    let n = 0;
    for (const id of Object.keys(p)) {
      if (n >= MAX.canciones) break;
      if (id.length > 300 || typeof p[id] !== 'string') continue;
      if (p[id] === 'todas' || /^\d{1,4}:\d{1,2}$/.test(p[id])) {
        out[id] = p[id];
        n++;
      }
    }
    return out;
  }

  function mismasPistas(a, b) {
    const x = Object.keys(a || {});
    const y = Object.keys(b || {});
    if (x.length !== y.length) return false;
    for (const k of x) if (a[k] !== b[k]) return false;
    return true;
  }

  /** ¿Dos configuraciones (semilla, ajustes, canciones y pistas de melodía) dan la misma música? */
  function mismaConfiguracion(a, b) {
    return a.semilla === b.semilla && mismosAjustes(a.ajustes || {}, b.ajustes || {}) && mismasCanciones(a.canciones || [], b.canciones || []) && mismasPistas(a.pistas, b.pistas);
  }

  /** Un identificador que no está en `existentes`: prefijo, la hora en base 36 y un contador si hace falta. */
  function nuevoId(prefijo, existentes, ahora) {
    const usados = new Set((existentes || []).map(function (x) { return typeof x === 'string' ? x : x.id; }));
    const base = prefijo + (ahora == null ? Date.now() : ahora).toString(36);
    let id = base;
    for (let i = 2; usados.has(id); i++) id = base + '-' + i;
    return id;
  }

  const API = {
    VERSION_FORMATO: VERSION_FORMATO,
    FORMATO: FORMATO,
    GENERACION: GENERACION,
    RANGOS: RANGOS,
    MAX: MAX,
    sanearAjustes: sanearAjustes,
    sanearAjustesApp: sanearAjustesApp,
    mismaConfiguracion: mismaConfiguracion,
    sanearPistas: sanearPistas,
    nuevoId: nuevoId,
    limpiarTexto: limpiarTexto,
    sanearCanciones: sanearCanciones,
    mismosAjustes: mismosAjustes,
    mismasCanciones: mismasCanciones,
    mismasPistas: mismasPistas,
    acotar: acotar,
    enRango: enRango,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.SesionesSaneado = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
