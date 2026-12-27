// Texto: escape para XML, años legibles y sugerencias para lo mal escrito.

// Caracteres que un XML no admite ni escritos como entidad (controles y medios pares suplentes): con uno, el SVG no abre.
const NO_VALIDOS_EN_XML = /[\u0000-\u0008\u000B\u000C\u000E-\u001F\uFFFE\uFFFF]|\p{Cs}/gu;

export function escapar(texto) {
  return String(texto).replace(NO_VALIDOS_EN_XML, '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
}

/** Un año como se lee: -300 es «300 a. C.». */
export const textoDeAnio = (anio) => { const n = Math.round(anio); return n < 0 ? `${-n} a. C.` : `${n}`; };

/** Un rango de años como se lee: «300 a. C. a 200». */
export const textoDeEpoca = ([desde, hasta]) => `${textoDeAnio(desde)} a ${textoDeAnio(hasta)}`;

/** Une una lista como en una frase: «a, b y c». */
export const enumerar = (lista) => (lista.length > 1 ? `${lista.slice(0, -1).join(', ')} y ${lista[lista.length - 1]}` : lista.join(''));

/** Distancia de edición entre dos textos cortos. */
function distancia(a, b) {
  const d = Array.from({ length: a.length + 1 }, (_, i) => [i, ...Array(b.length).fill(0)]);
  for (let j = 1; j <= b.length; j++) d[0][j] = j;
  for (let i = 1; i <= a.length; i++) for (let j = 1; j <= b.length; j++) d[i][j] = Math.min(d[i - 1][j] + 1, d[i][j - 1] + 1, d[i - 1][j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
  return d[a.length][b.length];
}

/** « (¿quisiste decir «x»?)» con el valor de `lista` que más se parece a `texto`, o '' si ninguno se parece. */
export function sugerencia(texto, lista) {
  const [cerca] = lista.map((valor) => ({ valor, d: distancia(String(texto), valor) })).sort((p, q) => p.d - q.d);
  return cerca && cerca.d <= 2 ? ` (¿quisiste decir «${cerca.valor}»?)` : '';
}

/** Un valor tal como se cita en un mensaje de error. `JSON.stringify` solo convertiría NaN e Infinity en «null». */
export const mostrar = (v) => {
  if (typeof v === 'function') return 'una función';
  return typeof v === 'number' || v === undefined ? String(v) : JSON.stringify(v);
};
