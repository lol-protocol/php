/*
 * Visualizaciones puras: ajustes de la MilkDrop: límites, validación, mezcla, importación y exportación, y cuáles van con cada estilo.
 *
 * Navegador y Node. visual-puro.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { acotar, limpiarTexto } = enNode ? require('./comun.js') : raiz.Comun;

  // Rangos permitidos de cada parámetro (lo que acepta la importación y los controles).
  const LIMITES = {
    zoom: { min: 0.95, max: 1.08, paso: 0.001, etiqueta: 'Zoom' },
    rot: { min: -0.05, max: 0.05, paso: 0.001, etiqueta: 'Giro' },
    warp: { min: 0, max: 0.03, paso: 0.0005, etiqueta: 'Ondulación' },
    warpFrec: { min: 1, max: 16, paso: 0.5, etiqueta: 'Frecuencia de la ondulación' },
    decay: { min: 0.85, max: 0.995, paso: 0.001, etiqueta: 'Estela' },
    tono: { min: -0.01, max: 0.01, paso: 0.0005, etiqueta: 'Cambio de color' },
    brillo: { min: 0.4, max: 1.6, paso: 0.05, etiqueta: 'Brillo' },
  };

  const CLAVES_NUMERICAS = Object.keys(LIMITES);

  const FORMAS_ONDA = ['Círculo', 'Línea', 'Lissajous', 'Espiral'];

  const PRESETS = [
    { nombre: 'Túnel', zoom: 1.035, rot: 0.004, warp: 0.004, warpFrec: 6, decay: 0.965, tono: 0.002, onda: 0, caleido: 0, brillo: 1 },
    { nombre: 'Remolino', zoom: 1.012, rot: 0.02, warp: 0.009, warpFrec: 3, decay: 0.975, tono: 0.004, onda: 1, caleido: 0, brillo: 0.9 },
    { nombre: 'Caleidoscopio', zoom: 1.02, rot: -0.008, warp: 0.006, warpFrec: 9, decay: 0.955, tono: 0.003, onda: 2, caleido: 1, brillo: 1 },
    { nombre: 'Nebulosa', zoom: 0.992, rot: 0.003, warp: 0.012, warpFrec: 2, decay: 0.982, tono: 0.001, onda: 0, caleido: 0, brillo: 0.8 },
    { nombre: 'Espejo', zoom: 1.04, rot: 0, warp: 0.003, warpFrec: 12, decay: 0.94, tono: 0.006, onda: 3, caleido: 1, brillo: 1.1 },
    { nombre: 'Lissajous', zoom: 1.006, rot: -0.015, warp: 0.002, warpFrec: 5, decay: 0.97, tono: 0.003, onda: 2, caleido: 0, brillo: 1 },
    { nombre: 'Aurora', zoom: 0.998, rot: 0.001, warp: 0.014, warpFrec: 1.5, decay: 0.988, tono: 0.0015, onda: 1, caleido: 0, brillo: 0.85 },
    { nombre: 'Pulso', zoom: 1.055, rot: 0.002, warp: 0.002, warpFrec: 8, decay: 0.93, tono: 0.004, onda: 0, caleido: 0, brillo: 1.25 },
    { nombre: 'Vórtice', zoom: 1.02, rot: 0.035, warp: 0.007, warpFrec: 4, decay: 0.972, tono: -0.003, onda: 3, caleido: 0, brillo: 1.05 },
    { nombre: 'Cristal', zoom: 1.015, rot: 0.012, warp: 0.005, warpFrec: 14, decay: 0.95, tono: 0.005, onda: 2, caleido: 1, brillo: 1.15 },
    { nombre: 'Océano', zoom: 1.003, rot: -0.004, warp: 0.016, warpFrec: 2.5, decay: 0.984, tono: 0.002, onda: 1, caleido: 0, brillo: 0.9 },
    { nombre: 'Brasas', zoom: 0.985, rot: -0.006, warp: 0.01, warpFrec: 5, decay: 0.978, tono: -0.002, onda: 0, caleido: 0, brillo: 1.1 },
  ];

  // Qué ajustes y qué color van con cada estilo de música (los nombres son los del generador).
  const ESTILO_PRESETS = {
    Ambiente: ['Nebulosa', 'Aurora', 'Océano'],
    Pop: ['Túnel', 'Pulso', 'Espejo', 'Cristal'],
    Orquestal: ['Remolino', 'Vórtice', 'Nebulosa', 'Brasas'],
    Chiptune: ['Caleidoscopio', 'Lissajous', 'Cristal'],
    'Lo-fi': ['Aurora', 'Océano', 'Remolino'],
    'Cajita de música': ['Cristal', 'Caleidoscopio', 'Nebulosa'],
    'Bossa nova': ['Océano', 'Aurora', 'Espejo'],
    Blues: ['Brasas', 'Océano', 'Remolino'],
    Rock: ['Pulso', 'Vórtice', 'Brasas', 'Túnel'],
    Barroco: ['Cristal', 'Caleidoscopio', 'Espejo'],
    Tango: ['Brasas', 'Remolino', 'Vórtice'],
    Jazz: ['Nebulosa', 'Aurora', 'Brasas'],
  };

  const MATIZ_ESTILO = { Ambiente: 190, Pop: 320, Orquestal: 40, Chiptune: 125, 'Lo-fi': 25, 'Cajita de música': 270, 'Bossa nova': 90, Blues: 215, Rock: 10, Barroco: 55, Tango: 350, Jazz: 245 };

  /** Un ajuste saneado: los números dentro de sus rangos, la onda entre 0 y 3, el nombre acotado. */
  function validar(p) {
    if (!p || typeof p !== 'object') return null;
    const out = { nombre: limpiarTexto(p.nombre, 40, 'Sin nombre') };
    for (const k of CLAVES_NUMERICAS) {
      const v = Number(p[k]);
      if (!Number.isFinite(v)) return null;
      out[k] = acotar(v, LIMITES[k].min, LIMITES[k].max);
    }
    const onda = Number(p.onda);
    if (!Number.isFinite(onda)) return null;
    out.onda = acotar(Math.round(onda), 0, FORMAS_ONDA.length - 1);
    out.caleido = Number(p.caleido) > 0.5 ? 1 : 0;
    return out;
  }

  /**
   * Mezcla de dos ajustes: k = 0 es a, k = 1 es b. La onda y el caleidoscopio no se interpolan.
   * @deprecated Sin uso en la aplicación (visto en diciembre de 2026): el paso de un ajuste a otro lo hace
   * interpolarPreset(), en visual-milkdrop.js. Se conserva como referencia.
   */
  function mezclar(a, b, k) {
    const out = { nombre: k < 0.5 ? a.nombre : b.nombre };
    for (const c of CLAVES_NUMERICAS) out[c] = a[c] + (b[c] - a[c]) * k;
    out.onda = k < 0.5 ? a.onda : b.onda;
    out.caleido = k < 0.5 ? a.caleido : b.caleido;
    return out;
  }

  /**
   * El mismo ajuste con menos movimiento, para quien lo pide (la preferencia «reducir movimiento»
   * del sistema o el interruptor de la aplicación). k = 1 deja el ajuste igual y k = 0 lo deja casi
   * quieto: el zoom se acerca a 1, el giro, la ondulación y el cambio de color a 0, el brillo no
   * pasa de 1 y la estela se alarga (la imagen cambia más despacio). No toca la forma de la onda
   * ni el espejo. Devuelve una copia.
   */
  function suavizarPreset(p, k) {
    const f = acotar(k, 0, 1);
    return Object.assign({}, p, {
      zoom: 1 + (p.zoom - 1) * f,
      rot: p.rot * f,
      warp: p.warp * f,
      tono: p.tono * f,
      brillo: Math.min(p.brillo, 1 + (p.brillo - 1) * f),
      decay: p.decay + Math.max(0, 0.985 - p.decay) * (1 - f),
    });
  }

  /** Un ajuste que va con el estilo: del grupo del estilo, distinto de `actual` si se puede. */
  function paraEstilo(estilo, azar, actual, lista) {
    const todos = lista || PRESETS;
    const nombres = ESTILO_PRESETS[estilo] || todos.map(function (p) { return p.nombre; });
    let candidatos = todos.filter(function (p) { return nombres.indexOf(p.nombre) >= 0 && p.nombre !== actual; });
    if (!candidatos.length) candidatos = todos.filter(function (p) { return p.nombre !== actual; });
    if (!candidatos.length) candidatos = todos;
    return candidatos[Math.floor(azar() * candidatos.length)];
  }

  /** De una lista que viene de fuera (lo guardado, un archivo), solo los ajustes que valen. */
  function validarPropios(lista) {
    return lista.map(validar).filter(Boolean);
  }

  /** El ajuste con el nombre que llevará como propio: los de fábrica no se pisan. */
  function comoPropio(p) {
    const deFabrica = PRESETS.some(function (x) { return x.nombre === p.nombre; });
    return deFabrica ? Object.assign({}, p, { nombre: p.nombre + ' (mío)' }) : p;
  }

  /** La lista de ajustes propios sin el que se llame `nombre`. */
  function sinPropio(propios, nombre) {
    return propios.filter(function (x) { return x.nombre !== nombre; });
  }

  /** La lista de ajustes propios con `p` al final; si ya había uno con ese nombre, lo reemplaza. */
  function agregarPropio(propios, p) {
    const propio = comoPropio(p);
    return sinPropio(propios, propio.nombre).concat([propio]);
  }

  const MAX_IMPORTADOS = 50;

  function serializar(lista) {
    return JSON.stringify({ formato: 'musica-infinita-presets', version: 1, presets: validarPropios(lista) }, null, 2);
  }

  /**
   * Lee un JSON de ajustes. Devuelve {presets, rechazados}; lanza un error con un mensaje
   * claro si el texto no es un JSON de ajustes. Acepta un arreglo suelto o {presets: [...]}.
   */
  function importar(texto) {
    let d;
    try {
      d = JSON.parse(texto);
    } catch (e) {
      throw new Error('El archivo no es un JSON válido', { cause: e });
    }
    const lista = Array.isArray(d) ? d : d && Array.isArray(d.presets) ? d.presets : null;
    if (!lista) throw new Error('El archivo no trae una lista de ajustes');
    const presets = [];
    let rechazados = 0;
    for (const p of lista.slice(0, MAX_IMPORTADOS)) {
      const v = validar(p);
      if (v) presets.push(v);
      else rechazados++;
    }
    rechazados += Math.max(0, lista.length - MAX_IMPORTADOS);
    return { presets: presets, rechazados: rechazados };
  }

  const API = {
    LIMITES: LIMITES,
    CLAVES_NUMERICAS: CLAVES_NUMERICAS,
    FORMAS_ONDA: FORMAS_ONDA,
    PRESETS: PRESETS,
    ESTILO_PRESETS: ESTILO_PRESETS,
    MATIZ_ESTILO: MATIZ_ESTILO,
    validar: validar,
    validarPropios: validarPropios,
    mezclar: mezclar,
    suavizarPreset: suavizarPreset,
    paraEstilo: paraEstilo,
    comoPropio: comoPropio,
    sinPropio: sinPropio,
    agregarPropio: agregarPropio,
    serializar: serializar,
    importar: importar,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.VisualPuroAjustes = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
