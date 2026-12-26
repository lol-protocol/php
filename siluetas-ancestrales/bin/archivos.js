// Lectura y escritura de archivos de los programas de bin/, con el mismo mensaje cuando fallan.

import { readFileSync, writeFileSync } from 'node:fs';

const MOTIVOS = { ENOENT: 'no existe el archivo o la carpeta', EISDIR: 'es una carpeta', EACCES: 'sin permiso' };
const motivo = (e) => MOTIVOS[e.code] ?? e.message;

/** El contenido de un archivo de texto; `pista` se añade al mensaje si no se puede leer. */
export function leerTexto(ruta, pista = '') {
  try { return readFileSync(ruta, 'utf8'); } catch (e) { throw new Error(`No se pudo leer ${ruta}: ${motivo(e)}.${pista}`, { cause: e }); }
}

export function escribirTexto(ruta, texto) {
  try { writeFileSync(ruta, texto); } catch (e) { throw new Error(`No se pudo escribir ${ruta}: ${motivo(e)}.`, { cause: e }); }
}
