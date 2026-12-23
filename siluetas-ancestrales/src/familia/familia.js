// Árbol de ascendencia en un solo SVG: la persona abajo y, encima, sus padres, abuelos y bisabuelos, cada uno con la ropa
// y los rasgos de su pueblo y de su época. Los nacimientos son coherentes entre generaciones (el padre unos 30 años mayor
// que el hijo y la madre unos 26, con variación) y cada ancestro se retrata a los 35 años, en su propio año.

import { generarPersona, generarPersonaConRopaNueva } from '../generador/generador.js';
import { validarDetalle } from '../generador/validacion.js';
import { GENERACIONES_MAX, GENERACIONES_MIN, nombreDeRuta, validarLinaje } from './linaje.js';
import { dibujarArbol } from './arbol.js';
import { crearAzar } from '../nucleo/azar.js';

export { GENERACIONES_MIN, GENERACIONES_MAX, nombreDeRuta };

const EDAD_RETRATO = 35; // edad con la que se dibuja a cada ancestro
const NACE_PADRE = 30, NACE_MADRE = 26; // años de diferencia con el hijo, en promedio

/**
 * Construye el árbol de ascendencia.
 * opc: { semilla, generaciones (1 a 4, por defecto 3), anio (año en que se retrata a la persona), edad (de la persona, por
 * defecto 30), sexo ('f'|'m'), etnia (de todos, salvo lo que diga el linaje), linaje ({ etnia, nombre, padre: {...}, madre: {...} }
 * con la etnia de cada ancestro; el que falta hereda la de su hijo) y las demás opciones de `generarPersona` para la persona
 * (piel…), `saludo` para todos y `detalle` ('minimo'|'medio'|'alto') y `compacto` (true: SVG más liviano) }.
 * Devuelve { svg, personas: [{ ruta, rol, generacion, sexo, edad, anio, nacimiento, etnia, nombre, persona }], titulo }.
 */
export function generarFamilia(opc = {}) {
  const { semilla = 1, generaciones = 3, anio = 1950, edad = 30, sexo, etnia, linaje, saludo, detalle = 'medio', compacto, ...resto } = opc;
  validarDetalle(detalle);
  if (!Number.isInteger(generaciones) || generaciones < GENERACIONES_MIN || generaciones > GENERACIONES_MAX) {
    throw new Error(`generaciones no válidas: ${JSON.stringify(generaciones)}. Debe ser un entero de ${GENERACIONES_MIN} a ${GENERACIONES_MAX}.`);
  }
  if (typeof anio !== 'number' || !Number.isFinite(anio)) throw new Error(`anio no válido: ${JSON.stringify(anio)}.`);
  validarLinaje(linaje, '', 0, generaciones);
  const azar = crearAzar(`familia:${semilla}`);
  const personas = [];

  const recorrer = (ruta, nodo, etniaHeredada, nacHijo, g) => {
    const sexoDe = g === 0 ? (sexo ?? azar.hijo('sexo').elegir(['f', 'm'])) : (ruta.endsWith('p') ? 'm' : 'f');
    const e = nodo?.etnia ?? etniaHeredada;
    let nacimiento, anioRetrato, edadRetrato;
    if (g === 0) { edadRetrato = edad; anioRetrato = anio; nacimiento = anio - edad; }
    else {
      nacimiento = Math.round(nacHijo - (sexoDe === 'm' ? NACE_PADRE : NACE_MADRE) + azar.hijo(`edad:${ruta}`).entre(-4, 4));
      edadRetrato = EDAD_RETRATO; anioRetrato = nacimiento + EDAD_RETRATO;
    }
    const opciones = { ...(g === 0 ? resto : {}), semilla: `${semilla}:${ruta || 'raiz'}`, sexo: sexoDe, edad: edadRetrato, anio: anioRetrato };
    if (saludo !== undefined) opciones.saludo = saludo; // el mismo saludo para todos
    if (e !== undefined) opciones.etnia = e;
    let persona;
    try { persona = opciones.ropaNueva || opciones.estilo ? generarPersonaConRopaNueva(opciones) : generarPersona(opciones); } catch (err) { throw new Error(`${nombreDeRuta(ruta)}: ${err.message}`, { cause: err }); }
    personas.push({ ruta, rol: nodo?.nombre ?? nombreDeRuta(ruta), generacion: g, sexo: sexoDe, edad: edadRetrato, anio: anioRetrato, nacimiento, etnia: persona.etnia, nombre: nodo?.nombre ?? null, persona });
    if (g < generaciones - 1) {
      recorrer(`${ruta}p`, nodo?.padre, e, nacimiento, g + 1);
      recorrer(`${ruta}m`, nodo?.madre, e, nacimiento, g + 1);
    }
  };
  recorrer('', linaje, etnia, anio - edad, 0);

  const titulo = `Árbol de ascendencia de ${generaciones} ${generaciones === 1 ? 'generación' : 'generaciones'}`;
  return { svg: dibujarArbol(personas, { generaciones, titulo, detalle, compacto }), personas, titulo };
}
