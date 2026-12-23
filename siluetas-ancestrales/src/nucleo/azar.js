// Azar con semilla: misma semilla, mismos resultados (nada de Math.random).

function xmur3(texto) {
  let h = 1779033703 ^ texto.length;
  for (let i = 0; i < texto.length; i++) {
    h = Math.imul(h ^ texto.charCodeAt(i), 3432918353);
    h = (h << 13) | (h >>> 19);
  }
  return () => {
    h = Math.imul(h ^ (h >>> 16), 2246822507);
    h = Math.imul(h ^ (h >>> 13), 3266489909);
    return (h ^= h >>> 16) >>> 0;
  };
}

function mulberry32(a) {
  return () => {
    a |= 0; a = (a + 0x6d2b79f5) | 0;
    let t = Math.imul(a ^ (a >>> 15), 1 | a);
    t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
  };
}

/** Azar determinista a partir de un número o un texto. Misma semilla, mismos resultados. */
export function crearAzar(semilla = 1) {
  const n = typeof semilla === 'number' ? semilla >>> 0 : xmur3(String(semilla))();
  const f = mulberry32(n);
  const azar = {
    n: f,
    entre: (a, b) => a + (b - a) * f(),
    int: (a, b) => a + Math.floor(f() * (b - a + 1)),
    bool: (p = 0.5) => f() < p,
    elegir: (lista) => lista[Math.floor(f() * lista.length)],
    /** pares [valor, peso] */
    ponderado(pares) {
      const total = pares.reduce((s, p) => s + p[1], 0);
      let r = f() * total;
      for (const [v, w] of pares) { if ((r -= w) <= 0) return v; }
      return pares[pares.length - 1][0];
    },
    /**
     * La lista en otro orden.
     * @deprecated Sin uso (revisado en 2026-12): ningún generador baraja listas; se conserva como referencia.
     */
    mezclar(lista) {
      const a = lista.slice();
      for (let i = a.length - 1; i > 0; i--) { const j = Math.floor(f() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; }
      return a;
    },
    /** Otro azar independiente derivado de este y de una etiqueta. */
    hijo: (etiqueta) => crearAzar(`${n}:${etiqueta}`),
  };
  return azar;
}
