// Grupos de la hoja de contacto: en qué grupo cae cada figura, en qué orden van y qué lugar ocupa cada una en la rejilla.

import { REGIONES } from '../../datos/catalogo/atuendos/regiones.js';

/** Épocas en que se reparten las figuras: cada una llega hasta el año anterior a `hasta`. Es un corte por siglos, solo para rotular. */
const EPOCAS = [
  { titulo: 'Antigüedad (hasta el 499)', hasta: 500 },
  { titulo: 'Años 500 a 1499', hasta: 1500 },
  { titulo: 'Siglos XVI y XVII', hasta: 1700 },
  { titulo: 'Siglo XVIII', hasta: 1800 },
  { titulo: 'Siglo XIX', hasta: 1900 },
  { titulo: 'Siglo XX en adelante', hasta: Infinity },
];
const REGIONES_ID = Object.keys(REGIONES);
const A_MEDIDA = { orden: Infinity, titulo: 'Vestuario a medida' };

/** Cada criterio dice, de una figura, el rótulo de su grupo y el orden de ese grupo en la hoja. */
const CRITERIOS = {
  region: ({ persona, aMedida }) => (aMedida ? A_MEDIDA : { orden: REGIONES_ID.indexOf(persona.region), titulo: REGIONES[persona.region] }),
  epoca: ({ persona, aMedida, conAnio }) => {
    if (aMedida && !conAnio) return A_MEDIDA;
    const orden = EPOCAS.findIndex((e) => persona.anioRopa < e.hasta);
    return { orden, titulo: EPOCAS[orden].titulo };
  },
};
export const AGRUPAR_ID = Object.keys(CRITERIOS);

/** Reparte las figuras ({ indice, persona, aMedida, conAnio }) en [{ titulo, figuras }]; dentro de cada grupo siguen en su orden. */
export function agruparFiguras(figuras, criterio) {
  const grupos = new Map();
  for (const f of figuras) {
    const { orden, titulo } = CRITERIOS[criterio](f);
    if (!grupos.has(titulo)) grupos.set(titulo, { orden, titulo, figuras: [] });
    grupos.get(titulo).figuras.push(f);
  }
  return [...grupos.values()].sort((a, b) => a.orden - b.orden).map(({ titulo, figuras: suyas }) => ({ titulo, figuras: suyas }));
}

/**
 * Coloca los grupos en la rejilla: uno que cabe en lo que queda de la fila va al lado del anterior; si no, empieza fila.
 * Devuelve { filas, grupos: [{ titulo, figuras, columna, fila, ancho }] }, con `ancho` en columnas.
 */
export function colocarGrupos(grupos, columnas) {
  let fila = 0, columna = 0;
  const puestos = grupos.map((g) => {
    if (columna && g.figuras.length > columnas - columna) { fila++; columna = 0; }
    const puesto = { ...g, columna, fila, ancho: Math.min(g.figuras.length, columnas) };
    fila += Math.ceil(g.figuras.length / columnas) - 1;
    columna = g.figuras.length > columnas ? columnas : columna + g.figuras.length;
    return puesto;
  });
  return { filas: fila + 1, grupos: puestos };
}
