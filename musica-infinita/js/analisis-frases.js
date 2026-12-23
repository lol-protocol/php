/*
 * Análisis: segmentación en frases y extracción de la progresión de acordes.
 *
 * Navegador y Node. analisis.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const T = enNode ? require('./teoria.js') : raiz.Teoria;
  const { redondear } = enNode ? require('./analisis-notas.js') : raiz.AnalisisNotas;

  /** Nota más grave del primer o del último ataque. */
  function bajoEn(notas, cual) {
    let ref = cual === 'ultimo' ? -Infinity : Infinity;
    for (const n of notas) {
      if (cual === 'ultimo' ? n.inicioPulso > ref : n.inicioPulso < ref) ref = n.inicioPulso;
    }
    let bajo = null;
    for (const n of notas) {
      if (Math.abs(n.inicioPulso - ref) < 0.1 && (bajo === null || n.nota < bajo)) bajo = n.nota;
    }
    return bajo;
  }

  /** Corta la melodía en frases: en silencios de un pulso o más, notas largas o cada 4 compases. */
  function segmentarFrases(melodia, pulsosCompas) {
    const frases = [];
    let desde = 0;
    const largoMax = pulsosCompas * 4;
    for (let i = 0; i < melodia.length; i++) {
      const m = melodia[i];
      const silencio = m.ioi - m.dur;
      const transcurrido = m.inicio + m.ioi - melodia[desde].inicio;
      const corte = silencio >= 1 || m.ioi >= 3 || transcurrido >= largoMax || i === melodia.length - 1;
      if (corte && i + 1 - desde >= 3) {
        frases.push({ desde: desde, hasta: i + 1, inicio: melodia[desde].inicio, pulsos: redondear(transcurrido) });
        desde = i + 1;
      } else if (corte && i === melodia.length - 1 && frases.length) {
        const f = frases[frases.length - 1];
        f.hasta = i + 1;
        f.pulsos = redondear(m.inicio + m.ioi - f.inicio);
      }
    }
    if (!frases.length) {
      const ult = melodia[melodia.length - 1];
      frases.push({ desde: 0, hasta: melodia.length, inicio: melodia[0].inicio, pulsos: redondear(ult.inicio + ult.ioi - melodia[0].inicio) });
    }
    return frases;
  }

  /** Un acorde cada medio compás (o cada compás si es de 3), relativo a la tónica. */
  function extraerAcordes(notas, tonica, pulsosCompas) {
    const paso = pulsosCompas % 2 === 0 && pulsosCompas >= 4 ? pulsosCompas / 2 : pulsosCompas;
    let fin = 0;
    for (const n of notas) fin = Math.max(fin, n.inicioPulso + n.durPulsos);
    const tramos = Math.ceil(fin / paso);
    const orden = notas.slice().sort(function (a, b) { return a.inicioPulso - b.inicioPulso; });
    const out = [];
    let j0 = 0;
    for (let t = 0; t < tramos; t++) {
      const a = t * paso;
      const b = a + paso;
      const h = new Array(12).fill(0);
      let bajo = null;
      while (j0 < orden.length && orden[j0].inicioPulso + orden[j0].durPulsos <= a - 16) j0++;
      for (let j = j0; j < orden.length; j++) {
        const n = orden[j];
        if (n.inicioPulso >= b) break;
        const solape = Math.min(b, n.inicioPulso + n.durPulsos) - Math.max(a, n.inicioPulso);
        if (solape <= 0) continue;
        // lo que suena en el tiempo fuerte pesa más
        const fuerte = n.inicioPulso <= a + 0.05 ? 1.5 : 1;
        h[T.mod(n.nota, 12)] += solape * fuerte;
        if (bajo === null || n.nota < bajo) bajo = n.nota;
      }
      const ac = T.detectarAcorde(h, bajo);
      const previo = out[out.length - 1];
      if (!ac) {
        if (previo) previo.pulsos += paso;
        continue;
      }
      const raizRel = T.mod(ac.raiz - tonica, 12);
      if (previo && previo.raizRel === raizRel && previo.tipo === ac.tipo) {
        previo.pulsos += paso;
      } else {
        out.push({ inicio: a, pulsos: paso, raizRel: raizRel, tipo: ac.tipo });
      }
    }
    return out;
  }

  /**
   * Acorde de la canción que suena en un pulso dado (o null).
   * @deprecated Sin uso en la aplicación (visto en diciembre de 2026): el generador busca el acorde con
   * acordeEnLista(), de voces.js. Se conserva como referencia.
   */
  function acordeEn(analisis, pulso) {
    const ac = analisis.acordes;
    let lo = 0;
    let hi = ac.length - 1;
    let r = null;
    while (lo <= hi) {
      const m = (lo + hi) >> 1;
      if (ac[m].inicio <= pulso + 1e-6) {
        r = ac[m];
        lo = m + 1;
      } else hi = m - 1;
    }
    return r;
  }

  const API = {
    acordeEn: acordeEn,
    segmentarFrases: segmentarFrases,
    extraerAcordes: extraerAcordes,
    bajoEn: bajoEn,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.AnalisisFrases = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
