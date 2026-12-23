/*
 * Texturas procedurales de los astros: cráteres y volcanes estampados sobre un mapa de alturas, y dónde hay nubes.
 * Funciones puras (sin DOM ni WebGL): corren en el navegador (<script>) y en Node (require).
 */
(function (raiz) {
  'use strict';

  const RUIDO = typeof module !== 'undefined' && module.exports
    ? require('./ruido.js') : raiz.AstrosTexturasRuido;
  const { crearRng, semillaDe, transicion, muestraEsfera } = RUIDO;

  // Estampa un cráter o una marca circular en un mapa, con wrap horizontal (la textura da la vuelta).
  function estampar(mapa, ancho, alto, cx, cy, r, valorDe) {
    const alcance = r * 1.3;
    const x0 = Math.floor(cx - alcance), x1 = Math.ceil(cx + alcance);
    const y0 = Math.max(0, Math.floor(cy - alcance));
    const y1 = Math.min(alto - 1, Math.ceil(cy + alcance));
    for (let y = y0; y <= y1; y++) {
      for (let x = x0; x <= x1; x++) {
        let dx = x - cx;
        if (dx > ancho / 2) dx -= ancho;
        else if (dx < -ancho / 2) dx += ancho;
        const dy = y - cy;
        const d = Math.sqrt(dx * dx + dy * dy) / r;
        if (d > 1.3) continue;
        const xw = ((x % ancho) + ancho) % ancho;
        mapa[y * ancho + xw] += valorDe(d);
      }
    }
  }

  // Estampa `cantidad` marcas en sitios al azar. El orden de los tres sorteos (x, y, radio) importa: con otro, el mapa cambia.
  function estamparVarias(mapa, ancho, alto, cantidad, rng, sortearRadio, valorDe) {
    for (let i = 0; i < cantidad; i++) {
      const cx = rng() * ancho;
      const cy = rng() * alto;
      estampar(mapa, ancho, alto, cx, cy, sortearRadio(), valorDe);
    }
  }

  // Forma de un cráter, en función de d (distancia al centro en radios): un cuenco poco profundo que
  // llega a 0 sin escalón en el borde, y un reborde apenas insinuado. -1 en el centro, +0,25 en el borde.
  // El color y el relieve parten de esta misma forma, con otra ganancia cada uno.
  function formaCrater(d) {
    if (d >= 1.3) return 0;
    const cuenco = d < 1 ? -Math.pow(1 - d * d, 2) : 0;
    const reborde = 0.25 * Math.exp(-Math.pow((d - 1) / 0.14, 2));
    return cuenco + reborde;
  }

  // Color: el centro del cráter se oscurece muy poco. Antes era el doble y con un escalón duro en el borde,
  // y los cráteres se veían como agujeros oscuros.
  function valorCrater(d) {
    return 0.07 * formaCrater(d);
  }

  // Cuántos de los cráteres que pide el catálogo se dibujan, y el radio mínimo (en fracción del ancho de la
  // textura). Muchos hoyitos iguales y juntos incomodan a quien tiene tripofobia: mejor pocos, y más anchos.
  const DENSIDAD_CRATERES = 0.5;

  // Octavas de ruido del terreno de los cuerpos rocosos y helados. Con 5 había grano fino; con 3 el terreno
  // es una mancha suave (alisado: la preferencia de quien lo usa).
  const OCTAVAS_TERRENO = 3;

  const RADIO_MINIMO_CRATER = 1 / 170;

  function estamparCrateres(mapa, ancho, alto, cantidad, rng, perfil) {
    const n = Math.round(cantidad * DENSIDAD_CRATERES);
    const rMin = ancho * RADIO_MINIMO_CRATER;
    estamparVarias(mapa, ancho, alto, n, rng, () => rMin + (ancho / 36) * Math.pow(rng(), 3), perfil || valorCrater);
  }

  // Mapa de alturas de los cráteres de un astro (negativo dentro del cuenco, positivo en el borde).
  // Lo comparten el color y el relieve, así que ambos ven exactamente los mismos cráteres.
  function mapaCrateres(astro, ancho, alto, perfil) {
    const mapa = new Float32Array(ancho * alto);
    if (astro.textura.craters) {
      estamparCrateres(mapa, ancho, alto, astro.textura.craters, crearRng(semillaDe(astro.id)), perfil);
    }
    return mapa;
  }

  // Manchas volcánicas (Ío). Igual que con los cráteres: muchas manchas pequeñas y brillantes, juntas, incomodan a
  // quien tiene tripofobia (Ío tenía 38 puntos y los 38 de menos de 40 píxeles). Ahora hay menos, son más anchas,
  // de borde suave (sin el cono de punta) y mezclan menos con el color vivo.
  const DENSIDAD_VOLCANES = 0.4;

  const RADIO_MINIMO_VOLCAN = 1 / 90;      // en fracción del ancho de la textura

  const INTENSIDAD_VOLCANES = 0.5;         // antes 0,9

  // Forma de una mancha: 1 en el centro y 0 en el borde, sin escalón ni punta (la pendiente en el borde es 0).
  function perfilVolcan(d) {
    return d < 1 ? Math.pow(1 - d * d, 2) : 0;
  }

  function estamparVolcanes(mapa, ancho, alto, cantidad, rng) {
    const n = Math.round(cantidad * DENSIDAD_VOLCANES);
    const rMin = ancho * RADIO_MINIMO_VOLCAN;
    estamparVarias(mapa, ancho, alto, n, rng, () => rMin + (ancho / 60) * rng(), perfilVolcan);
  }

  // Cuánto tapan las nubes en (u, v), de 0 a 0,85. Con el `umbral` más alto hay menos. Lo comparten la capa de nubes
  // aparte y las nubes pintadas en el color base.
  function coberturaDeNubes(u, v, semilla, umbral = 0.52) {
    return transicion(muestraEsfera(u, v, 3.2, semilla + 11, 5), umbral, 0.12) * 0.85;
  }

  const API = {
    formaCrater: formaCrater,
    valorCrater: valorCrater,
    DENSIDAD_CRATERES: DENSIDAD_CRATERES,
    OCTAVAS_TERRENO: OCTAVAS_TERRENO,
    estamparCrateres: estamparCrateres,
    mapaCrateres: mapaCrateres,
    DENSIDAD_VOLCANES: DENSIDAD_VOLCANES,
    INTENSIDAD_VOLCANES: INTENSIDAD_VOLCANES,
    perfilVolcan: perfilVolcan,
    estamparVolcanes: estamparVolcanes,
    coberturaDeNubes: coberturaDeNubes
  };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    raiz.AstrosTexturasFormas = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
