// Consultas a las tablas del catálogo (objetos { id: valor }).

/** El valor propio de `tabla` con ese id, o `undefined`: `constructor` o `toString` no son ids, aunque todo objeto los herede. */
export const propio = (tabla, id) => (Object.hasOwn(tabla, id) ? tabla[id] : undefined);

/** Copia profunda de datos simples (listas, objetos y valores), para no entregar los del catálogo. No usa `structuredClone`: no está en todo entorno. */
export const copiar = (v) => {
  if (Array.isArray(v)) return v.map(copiar);
  return v !== null && typeof v === 'object' ? Object.fromEntries(Object.entries(v).map(([k, x]) => [k, copiar(x)])) : v;
};
