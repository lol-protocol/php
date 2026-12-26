// Ayudantes compartidos por las pruebas (no es una prueba: no termina en .test.js).

/** Pares [x, y] de una ruta SVG con comandos absolutos («x y» separados por espacio). */
export const puntosDeRuta = (d) => [...d.matchAll(/(-?\d+(?:\.\d+)?) (-?\d+(?:\.\d+)?)/g)].map((m) => [Number(m[1]), Number(m[2])]);

/**
 * Comprobación estricta de XML (un .svg suelto se lee con un analizador XML, que es más exigente que el HTML de una página):
 * etiquetas balanceadas, atributos siempre con valor entre comillas y sin repetirse, entidades válidas, un solo elemento raíz,
 * ids únicos y todas las referencias (`href="#id"`, `url(#id)`) a ids que existen. Lanza un Error que dice qué falla.
 */
export function comprobarXml(svg, etiqueta = 'SVG') {
  const falla = (m) => { throw new Error(`${etiqueta}: ${m}`); };
  if (!/^<svg [^>]*xmlns="http:\/\/www\.w3\.org\/2000\/svg"/.test(svg)) falla('no empieza con <svg xmlns=…>');
  const pila = [];
  let raices = 0, i = 0;
  const etiquetaRe = /<(\/?)([a-zA-Z][\w:.-]*)((?:\s+[\w:.-]+="[^"<]*")*)\s*(\/?)>/y;
  while (i < svg.length) {
    if (svg[i] !== '<') {
      const j = svg.indexOf('<', i);
      const texto = svg.slice(i, j < 0 ? svg.length : j);
      if (/&(?!(amp|lt|gt|quot|apos|#\d+|#x[0-9a-f]+);)/i.test(texto) || texto.includes('>')) falla(`texto con ">" o "&" sin escapar: ${texto.slice(0, 60)}`);
      i = j < 0 ? svg.length : j;
      continue;
    }
    etiquetaRe.lastIndex = i;
    const m = etiquetaRe.exec(svg);
    if (!m) falla(`etiqueta mal formada cerca de «${svg.slice(i, i + 80)}»`);
    const [todo, cierra, nombre, atributos, auto] = m;
    const nombres = [...atributos.matchAll(/\s+([\w:.-]+)=/g)].map((x) => x[1]);
    if (new Set(nombres).size !== nombres.length) falla(`atributo repetido en <${nombre}${atributos.slice(0, 80)}>`);
    for (const v of atributos.matchAll(/="([^"]*)"/g)) if (/&(?!(amp|lt|gt|quot|apos|#\d+|#x[0-9a-f]+);)/i.test(v[1])) falla(`"&" sin escapar en un atributo de <${nombre}>`);
    if (cierra) { if (pila.pop() !== nombre) falla(`cierre inesperado </${nombre}>`); }
    else if (!auto) { if (!pila.length) raices++; pila.push(nombre); } else if (!pila.length) raices++;
    i += todo.length;
  }
  if (pila.length) falla(`sin cerrar: ${pila.join(', ')}`);
  if (raices !== 1) falla(`debe haber un solo elemento raíz y hay ${raices}`);
  const ids = [...svg.matchAll(/\sid="([^"]+)"/g)].map((m) => m[1]);
  const unicos = new Set(ids);
  if (unicos.size !== ids.length) falla(`ids repetidos (${ids.find((x, k) => ids.indexOf(x) !== k)})`);
  for (const r of [...svg.matchAll(/href="#([^"]+)"/g), ...svg.matchAll(/url\(#([^)]+)\)/g)]) if (!unicos.has(r[1])) falla(`referencia a un id que no existe: #${r[1]}`);
}

export const media = (xs) => xs.reduce((a, b) => a + b, 0) / xs.length;
/** Los `id` que define un SVG. */
export const idsDe = (svg) => new Set([...svg.matchAll(/ id="([^"]+)"/g)].map((m) => m[1]));
