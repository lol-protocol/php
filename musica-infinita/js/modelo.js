/*
 * Modelos aprendidos de las canciones: cadenas de Markov de la melodía y de los acordes.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const T = enNode ? require('./teoria.js') : raiz.Teoria;
  const { acotar } = enNode ? require('./utilidades.js') : raiz.Utilidades;

  function claveToken(dg, ioi) {
    return dg + '|' + Math.round(ioi * 1000) / 1000;
  }

  function leerToken(t) {
    const i = t.indexOf('|');
    return { dg: Number(t.slice(0, i)), ioi: Number(t.slice(i + 1)) };
  }

  function sumar(mapa, clave, valor, peso) {
    let m = mapa.get(clave);
    if (!m) {
      m = new Map();
      mapa.set(clave, m);
    }
    m.set(valor, (m.get(valor) || 0) + peso);
  }

  function entrenar(canciones) {
    const melodico = new Map(); // contexto -> Map(token -> peso)
    const armonico = { mayor: new Map(), menor: new Map() }; // contexto -> Map(acorde -> peso)
    const ritmoArmonico = new Map(); // pulsos -> peso
    for (const c of canciones) {
      const peso = c.peso == null ? 1 : c.peso;
      if (peso <= 0) continue;
      for (const f of c.frases) {
        const hist = ['^'];
        for (let i = f.desde; i < f.hasta; i++) {
          const m = c.melodia[i];
          const dg = i === f.desde ? 0 : acotar(m.g - c.melodia[i - 1].g, -9, 9);
          const tok = i === f.desde ? claveToken('i' + T.mod(m.g, 7), m.ioi) : claveToken(dg, m.ioi);
          for (let o = 1; o <= 3 && o <= hist.length; o++) {
            sumar(melodico, hist.slice(-o).join(','), tok, peso);
          }
          hist.push(tok);
        }
      }
      const cad = armonico[c.modo === 'menor' ? 'menor' : 'mayor'];
      const hist = ['^'];
      for (const a of c.acordes) {
        const tok = a.raizRel + ':' + simplificarTipo(a.tipo);
        if (hist[hist.length - 1] === tok) continue;
        for (let o = 1; o <= 2 && o <= hist.length; o++) sumar(cad, hist.slice(-o).join(','), tok, peso);
        hist.push(tok);
        const p = Math.min(8, a.pulsos);
        ritmoArmonico.set(p, (ritmoArmonico.get(p) || 0) + peso);
      }
    }
    return { melodico: melodico, armonico: armonico, ritmoArmonico: ritmoArmonico };
  }

  function simplificarTipo(t) {
    return t === 'maj7' ? 'M' : t === 'm7' ? 'm' : t === 'aug' ? 'M' : t;
  }

  const API = {
    entrenar: entrenar,
    claveToken: claveToken,
    leerToken: leerToken,
    simplificarTipo: simplificarTipo,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.Modelo = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
