// Auditoría de accesibilidad con axe-core, en claro y en oscuro.
import { aqui, salida, prototipo, axeRuta, URL_JUEGO, URL_PROTOTIPO, REVISAR_PERMITIDO, ETIQUETAS_AXE, igual, verdadero, ejecutable, navegador, errores, abrir, con, primera, juegoSinScript, paginaDeFragmentos, auditar, pruebas, prueba } from '../ayudas.mjs';

// --- axe, en claro y en oscuro ---------------------------------------------------------------------------------

for (const esquema of ['light', 'dark']) {
  const modo = esquema === 'light' ? 'claro' : 'oscuro';
  const opciones = { colorScheme: esquema };

  prueba(`axe: el juego al empezar (${modo})`, () => con(URL_JUEGO, opciones, auditar));
  prueba(`axe: el juego con una palabra revelada en cada frase (${modo})`, () => con(URL_JUEGO, opciones, async (p) => {
    await p.evaluate(() => document.querySelectorAll('figure.citas-pos-juego').forEach((f) => f.querySelector('.jw').click()));
    await auditar(p);
  }));
  prueba(`axe: el juego con todas las palabras reveladas (${modo})`, () => con(URL_JUEGO, opciones, async (p) => {
    await p.evaluate(() => document.querySelectorAll('.jbar [data-accion=todas]').forEach((b) => b.click()));
    await auditar(p);
  }));
  prueba(`axe: el juego sin JavaScript (${modo})`, () => con(null, opciones, async (p) => {
    await p.setContent(juegoSinScript());
    await auditar(p);
  }));
  prueba(`axe: el prototipo de la paleta (${modo})`, () => con(URL_PROTOTIPO, opciones, auditar));
  prueba(`axe: el prototipo con la categoría junto a cada palabra y solo la marca (${modo})`, () => con(URL_PROTOTIPO, opciones, async (p) => {
    await p.selectOption('#etiquetas', 'si');
    await p.selectOption('#marcas', 'marca');
    await auditar(p);
  }));
  prueba(`axe: los fragmentos de sitio y de correo (${modo})`, () => con(null, opciones, async (p) => {
    await p.setContent(paginaDeFragmentos());
    await auditar(p);
  }));
}

