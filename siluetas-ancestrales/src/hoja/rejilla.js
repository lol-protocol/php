// Dibujo de la hoja de contacto: una figura por celda, en filas de izquierda a derecha, con su rótulo al pie
// y, si la hoja va por grupos, el nombre de cada grupo encima de sus figuras.

import { ALTO_FIGURA, ALTO_TITULO, ANCHO_FIGURA, armarLamina, crearAnidador, LINEA, pieDeFigura, TINTA } from '../dibujo/lamina.js';
import { escapar } from '../nucleo/texto.js';
import { etapaDeEdad } from '../nucleo/edades.js';

const ANCHO_CELDA = 150;
const ALTO_PIE = 44, MARGEN = 12;
const ALTO_GRUPO = 30; // el rótulo de un grupo
const MAX_ROTULO = 24;
const QUIEN = { infantil: { f: 'Niña', m: 'Niño' }, adulta: { f: 'Mujer', m: 'Hombre' }, mayor: { f: 'Anciana', m: 'Anciano' } };

/** Cómo se rotula a la persona al pie: niño o niña hasta los 12 años, anciano o anciana desde los 65. */
const rotuloDe = ({ sexo, edad }) => `${QUIEN[etapaDeEdad(edad)][sexo]}, ${edad} años`;

/** Acorta por caracteres y no por unidades UTF-16, para no partir un emoji. */
const acortar = (texto, max = MAX_ROTULO) => {
  const letras = [...texto];
  return letras.length > max ? `${letras.slice(0, max - 1).join('')}…` : texto;
};

/** El nombre del grupo con una línea debajo, a lo ancho de sus columnas. Si no cabe se acorta, y el nombre entero queda en su <title>. */
function rotuloDeGrupo({ titulo, ancho }, x, y) {
  const fin = x + ancho * ANCHO_CELDA - 12;
  return `<g><title>${escapar(titulo)}</title><text x="${x + 6}" y="${y + 14}" font-size="12.5" font-weight="700" fill="${TINTA}">${escapar(acortar(titulo, ancho * 22 - 4))}</text>`
    + `<path d="M${x + 6} ${y + 20}H${fin}" stroke="${LINEA}" stroke-width="1" fill="none"/></g>`;
}

/** `grupos`: los de `colocarGrupos`. Sin `conGrupos` hay uno solo y no se rotula. */
export function dibujarHoja(grupos, { columnas, filas, titulo, etiquetas, conGrupos, detalle, compacto }) {
  const anidar = crearAnidador({ detalle, compacto });
  const altoFila = ALTO_FIGURA + (etiquetas ? ALTO_PIE : 12);
  const W = columnas * ANCHO_CELDA + MARGEN * 2;
  // Las filas donde empieza algún grupo llevan encima el lugar de su rótulo.
  const conRotulo = new Set(conGrupos ? grupos.map((g) => g.fila) : []);
  const yDeFila = (fila) => ALTO_TITULO + fila * altoFila + [...conRotulo].filter((f) => f <= fila).length * ALTO_GRUPO;
  const H = yDeFila(filas - 1) + altoFila + MARGEN;
  let cuerpo = '';
  for (const g of grupos) {
    if (conGrupos) cuerpo += rotuloDeGrupo(g, MARGEN + g.columna * ANCHO_CELDA, yDeFila(g.fila) - ALTO_GRUPO);
    g.figuras.forEach(({ persona }, i) => {
      const col = g.columna + (i % columnas), fila = g.fila + Math.floor(i / columnas);
      const x = MARGEN + col * ANCHO_CELDA + (ANCHO_CELDA - ANCHO_FIGURA) / 2, y = yDeFila(fila);
      cuerpo += anidar(persona, x, y);
      if (etiquetas) cuerpo += pieDeFigura({ x: x + ANCHO_FIGURA / 2, y: y + ALTO_FIGURA + 14, principal: acortar(persona.titulo), detalle: rotuloDe(persona), cuerpoLetra: 11.5 });
    });
  }
  return armarLamina({ ancho: W, alto: H, titulo, cuerpo });
}
