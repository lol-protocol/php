// Lectura de argumentos que comparten los programas de bin/. Una opción mal escrita, repetida o sin su valor es un error, no se ignora.

import { sugerencia } from '../src/nucleo/texto.js';

const AYUDA = ['ayuda', 'help'];

/**
 * Lee `args` (process.argv.slice(2)). `booleanas` y `conValor` son nombres sin los guiones; `-o` se acepta si `conValor` trae 'o'.
 * `sueltos`: cuántos argumentos sin guiones se admiten. Devuelve { val, num, flag, sueltos, pideAyuda }.
 */
export function leerArgumentos(args, { booleanas = [], conValor = [], sueltos: admitidos = 0 }) {
  const conocidas = [...AYUDA, ...booleanas, ...conValor].filter((n) => n !== 'o').map((n) => `--${n}`);
  const esOpcion = (a) => a.startsWith('--') || a === '-o' || a === '-h';
  const valores = new Map(), sueltos = [];
  for (let i = 0; i < args.length; i++) {
    const a = args[i];
    if (a === '-h') { valores.set('ayuda', true); continue; }
    if (!esOpcion(a) && sueltos.length < admitidos) { sueltos.push(a); continue; }
    if (!esOpcion(a)) throw new Error(`Argumento inesperado: ${JSON.stringify(a)}. Las opciones empiezan con -- (usa --ayuda).`);
    const nombre = a.replace(/^--?/, '');
    if (a === '-o' ? !conValor.includes('o') : !conocidas.includes(a)) throw new Error(`Opción desconocida: ${a}${sugerencia(a, conocidas)}. Usa --ayuda para ver las opciones.`);
    if (valores.has(nombre)) throw new Error(`Opción repetida: ${a}.`);
    if (!conValor.includes(nombre)) { valores.set(nombre, true); continue; }
    const valor = args[++i];
    if (valor === undefined || esOpcion(valor)) throw new Error(`Falta el valor de ${a}${a === '-o' ? ' (el archivo de salida)' : ''}.`);
    valores.set(nombre, valor);
  }
  const val = (n) => valores.get(n);
  return {
    val,
    flag: (n) => valores.has(n),
    /** El valor como número; `porDefecto` si no se dio. */
    num: (n, porDefecto) => {
      if (!valores.has(n)) return porDefecto;
      const v = val(n).trim() === '' ? NaN : Number(val(n));
      if (!Number.isFinite(v)) throw new Error(`--${n} debe ser un número, no ${JSON.stringify(val(n))}.`);
      return v;
    },
    sueltos,
    pideAyuda: AYUDA.some((n) => valores.has(n)),
  };
}

/** Corre un programa: si algo falla muestra «Error: …» y sale con código 2. Sin process.exit al terminar bien, que cortaría la salida por una tubería. */
export function ejecutar(programa) {
  try { programa(); } catch (e) { console.error(`Error: ${e.message}`); process.exitCode = 2; }
}
