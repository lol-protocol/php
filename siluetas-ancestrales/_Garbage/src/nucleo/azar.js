// De azar.js: era un método del objeto que devuelve `crearAzar`; aquí recibe ese azar como primer parámetro.

/** La lista en otro orden. Sin uso: ningún generador baraja listas. */
export function mezclar(azar, lista) {
  const a = lista.slice();
  for (let i = a.length - 1; i > 0; i--) { const j = Math.floor(azar.n() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; }
  return a;
}
