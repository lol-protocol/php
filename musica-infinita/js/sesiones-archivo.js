/*
 * Sesiones: Exportar e importar la sesión completa (JSON) y fusionarla con la actual.
 *
 * Lógica pura (navegador y Node), sin DOM ni almacenamiento. sesiones.js junta todas las piezas
 * y expone la API pública (ver ese archivo).
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const VP = enNode ? require('./visual-puro.js') : raiz.VisualPuro;
  const { VERSION_FORMATO, FORMATO, MAX, limpiarTexto, sanearAjustesApp, mismaConfiguracion, nuevoId } = enNode ? require('./sesiones-saneado.js') : raiz.SesionesSaneado;
  const { validarFavorito } = enNode ? require('./sesiones-favoritos.js') : raiz.SesionesFavoritos;
  const { validarLista } = enNode ? require('./sesiones-listas.js') : raiz.SesionesListas;

  /** Bytes a base64, por trozos (un MIDI grande no cabe en una sola llamada). */
  function aBase64(bytes) {
    let s = '';
    for (let i = 0; i < bytes.length; i += 0x8000) s += String.fromCharCode.apply(null, bytes.subarray(i, i + 0x8000));
    return raiz.btoa(s);
  }

  /** Base64 a bytes. Lanza un error si el texto no es base64 válido. */
  function deBase64(s) {
    if (typeof s !== 'string' || !/^[A-Za-z0-9+/]*={0,2}$/.test(s) || s.length % 4 !== 0) throw new Error('base64 inválido');
    const bin = raiz.atob(s);
    const out = new Uint8Array(bin.length);
    for (let i = 0; i < bin.length; i++) out[i] = bin.charCodeAt(i);
    return out;
  }

  /**
   * El JSON de una sesión. datos: {ajustes, favoritos, listas, presets, canciones:
   * [{id, nombre, activo, bytes?}], incluirMidi, ahora}. Con incluirMidi van los bytes de los
   * MIDI propios (los ejemplos nunca: ya vienen con la aplicación).
   */
  function exportarSesion(datos) {
    const canciones = (datos.canciones || []).map(function (c) {
      const o = { id: c.id, nombre: c.nombre, activo: c.activo !== false };
      if (datos.incluirMidi && c.bytes && c.id.indexOf('propio:') === 0) o.midi = aBase64(c.bytes);
      return o;
    });
    return JSON.stringify({
      formato: FORMATO,
      version: VERSION_FORMATO,
      creado: new Date(datos.ahora == null ? Date.now() : datos.ahora).toISOString(),
      incluyeMidi: !!datos.incluirMidi,
      ajustes: sanearAjustesApp(datos.ajustes, datos),
      favoritos: (datos.favoritos || []).map(function (f) { return validarFavorito(f, datos); }).filter(Boolean),
      listas: (datos.listas || []).map(validarLista).filter(Boolean),
      presets: (datos.presets || []).map(VP.validar).filter(Boolean),
      canciones: canciones,
    }, null, 1);
  }

  /**
   * Lee una sesión exportada. Devuelve {ajustes, favoritos, listas, presets, canciones, avisos}
   * con todo saneado (las canciones traen `bytes` si el archivo los incluía). Lanza un error
   * claro si el texto no es una sesión de esta aplicación, es de una versión más nueva o pesa demasiado.
   */
  function importarSesion(textoJson, opciones) {
    const o = opciones || {};
    if (typeof textoJson !== 'string') throw new TypeError('Se esperaba el texto JSON de la sesión');
    if (textoJson.length > MAX.texto) throw new Error('El archivo es demasiado grande');
    let d;
    try {
      d = JSON.parse(textoJson);
    } catch (e) {
      throw new Error('El archivo no es un JSON válido', { cause: e });
    }
    if (!d || typeof d !== 'object' || d.formato !== FORMATO) throw new Error('El archivo no es una sesión de Música infinita');
    if (!(Number(d.version) >= 1) || Number(d.version) > VERSION_FORMATO) throw new Error('La sesión es de una versión más nueva de la aplicación');
    const avisos = [];
    const descartar = function (cuantos, que) {
      if (cuantos) avisos.push(cuantos + ' ' + que + ' descartados por inválidos');
    };

    const favoritos = [];
    const ids = new Set();
    const lf = Array.isArray(d.favoritos) ? d.favoritos : [];
    for (const f of lf.slice(0, MAX.favoritos)) {
      const v = validarFavorito(f, o);
      if (v && !ids.has(v.id)) {
        ids.add(v.id);
        favoritos.push(v);
      }
    }
    descartar(lf.length - favoritos.length, 'favoritos');

    const listas = [];
    const idl = new Set();
    const ll = Array.isArray(d.listas) ? d.listas : [];
    for (const l of ll.slice(0, MAX.listas)) {
      const v = validarLista(l);
      if (v && !idl.has(v.id)) {
        idl.add(v.id);
        listas.push(v);
      }
    }
    descartar(ll.length - listas.length, 'listas');

    const presets = [];
    const lp = Array.isArray(d.presets) ? d.presets : [];
    for (const p of lp.slice(0, 50)) {
      const v = VP.validar(p);
      if (v) presets.push(v);
    }
    descartar(lp.length - presets.length, 'ajustes de la MilkDrop');

    const canciones = [];
    const idc = new Set();
    let total = 0;
    let sinBytes = 0;
    const lc = Array.isArray(d.canciones) ? d.canciones : [];
    for (const c of lc.slice(0, MAX.canciones)) {
      if (!c || typeof c.id !== 'string' || !c.id || c.id.length > 300 || idc.has(c.id)) continue;
      idc.add(c.id);
      const cancion = { id: c.id, nombre: limpiarTexto(c.nombre, 200, c.id), activo: c.activo !== false };
      if (typeof c.midi === 'string' && c.id.indexOf('propio:') === 0) {
        try {
          const bytes = deBase64(c.midi);
          if (bytes.length > MAX.midi || total + bytes.length > MAX.midiTotal) sinBytes++;
          else {
            total += bytes.length;
            cancion.bytes = bytes;
          }
        } catch (e) {
          sinBytes++;
        }
      }
      canciones.push(cancion);
    }
    descartar(Math.max(0, lc.length - canciones.length), 'canciones');
    if (sinBytes) avisos.push(sinBytes + ' MIDI no se pudieron leer o son demasiado grandes');

    return { ajustes: sanearAjustesApp(d.ajustes, o), favoritos: favoritos, listas: listas, presets: presets, canciones: canciones, avisos: avisos, incluyeMidi: d.incluyeMidi === true };
  }

  /**
   * Une lo importado con lo que ya hay. actual y importado: {favoritos, listas, presets}.
   * Un favorito que ya está (misma configuración) no se repite; si el id choca con otro favorito
   * distinto, el importado toma un id nuevo y las listas importadas se ajustan a él. Si el nombre
   * choca, el importado lleva « (importado)». Las listas y los ajustes de la MilkDrop con el mismo
   * nombre/id se reemplazan o se renombran del mismo modo. Devuelve {favoritos, listas, presets, resumen}.
   */
  function fusionar(actual, importado, ahora) {
    const favoritos = actual.favoritos.slice();
    const mapa = new Map(); // id importado -> id final
    const resumen = { favoritosNuevos: 0, favoritosRepetidos: 0, favoritosRenombrados: 0, listasNuevas: 0, presetsNuevos: 0 };
    for (const f of importado.favoritos) {
      const igual = favoritos.find(function (x) { return mismaConfiguracion(x, f); });
      if (igual) {
        mapa.set(f.id, igual.id);
        resumen.favoritosRepetidos++;
        continue;
      }
      if (favoritos.length >= MAX.favoritos) continue;
      const nuevo = Object.assign({}, f);
      if (favoritos.some(function (x) { return x.id === f.id; })) nuevo.id = nuevoId('f', favoritos.concat(importado.favoritos), ahora);
      if (favoritos.some(function (x) { return x.nombre === nuevo.nombre; })) {
        nuevo.nombre = limpiarTexto(nuevo.nombre, MAX.nombre - 12) + ' (importado)';
        resumen.favoritosRenombrados++;
      }
      mapa.set(f.id, nuevo.id);
      favoritos.push(nuevo);
      resumen.favoritosNuevos++;
    }
    const listas = actual.listas.slice();
    for (const l of importado.listas) {
      if (listas.length >= MAX.listas) break;
      const nueva = Object.assign({}, l, {
        items: l.items.map(function (it) { return it.tipo === 'favorito' && mapa.has(it.ref) ? Object.assign({}, it, { ref: mapa.get(it.ref) }) : it; }),
      });
      if (listas.some(function (x) { return x.id === nueva.id; })) nueva.id = nuevoId('l', listas.concat(importado.listas), ahora);
      if (listas.some(function (x) { return x.nombre === nueva.nombre; })) nueva.nombre = limpiarTexto(nueva.nombre, MAX.nombre - 12) + ' (importada)';
      listas.push(nueva);
      resumen.listasNuevas++;
    }
    let presets = actual.presets.slice();
    for (const p of importado.presets) {
      const q = VP.PRESETS.some(function (x) { return x.nombre === p.nombre; }) ? Object.assign({}, p, { nombre: p.nombre + ' (mío)' }) : p;
      presets = presets.filter(function (x) { return x.nombre !== q.nombre; }).concat([q]);
      resumen.presetsNuevos++;
    }
    return { favoritos: favoritos, listas: listas, presets: presets, resumen: resumen };
  }

  const API = {
    aBase64: aBase64,
    deBase64: deBase64,
    exportarSesion: exportarSesion,
    importarSesion: importarSesion,
    fusionar: fusionar,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.SesionesArchivo = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
