// Linaje de la familia: nombres de cada lugar del árbol (padre, madre, abuelos…) y validación de la forma del linaje.

export const GENERACIONES_MIN = 1, GENERACIONES_MAX = 4;

const NOMBRES = {
  '': 'Persona', p: 'Padre', m: 'Madre',
  pp: 'Abuelo paterno', pm: 'Abuela paterna', mp: 'Abuelo materno', mm: 'Abuela materna',
};

/** Nombre del lugar de la persona en el árbol. `ruta` es la cadena de p (padre) y m (madre) desde la persona. */
export function nombreDeRuta(ruta) {
  if (Object.hasOwn(NOMBRES, ruta)) return NOMBRES[ruta];
  const sexo = ruta.endsWith('p') ? 'Bisabuelo' : 'Bisabuela';
  const lado = ruta.slice(0, -1).split('').map((c) => (c === 'p' ? 'paterno' : 'materno')).join(' ');
  return `${sexo} ${lado}`.replace(/^(Bisab\w+) (\w+) (\w+)$/, (_, b, x, y) => `${b} ${x}, ${y}`);
}

const CLAVES_NODO = new Set(['etnia', 'padre', 'madre', 'nombre']);

/** Comprueba la forma del linaje; lanza un error que dice en qué nodo está el problema. */
export function validarLinaje(nodo, ruta = '', profundidad = 0, maxima = GENERACIONES_MAX) {
  if (nodo === undefined || nodo === null) return;
  const donde = ruta === '' ? 'linaje' : `linaje (${nombreDeRuta(ruta)})`;
  if (typeof nodo !== 'object' || Array.isArray(nodo)) throw new Error(`${donde}: debe ser un objeto { etnia, padre, madre }.`);
  for (const k of Object.keys(nodo)) if (!CLAVES_NODO.has(k)) throw new Error(`${donde}: clave desconocida «${k}». Claves posibles: ${[...CLAVES_NODO].join(', ')}.`);
  if (nodo.nombre !== undefined && typeof nodo.nombre !== 'string') throw new Error(`${donde}: «nombre» debe ser un texto.`);
  if (profundidad >= maxima - 1 && (nodo.padre || nodo.madre)) throw new Error(`${donde}: tiene padres, pero el árbol solo llega a ${maxima} generaciones (usa generaciones: ${profundidad + 2}).`);
  validarLinaje(nodo.padre, `${ruta}p`, profundidad + 1, maxima);
  validarLinaje(nodo.madre, `${ruta}m`, profundidad + 1, maxima);
}
