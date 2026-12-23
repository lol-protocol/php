// De cabeza.js: un color y dos reexportaciones.
import { aclarar, mezclar } from '../../../../src/nucleo/color.js';
import { lerp } from '../../../../src/nucleo/numeros.js';

/**
 * Color de brillo de un cabello.
 * @deprecated Sin uso desde 2026-12: el volumen del pelo sale de los degradados de dibujo/pintor.js.
 */
export const brilloCabello = (c) => aclarar(c, 0.18);

/** @deprecated Sin uso desde aquí (revisado en 2026-12): se importan de nucleo/color.js y nucleo/numeros.js. */
export { mezclar, lerp };
