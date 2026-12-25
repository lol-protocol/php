// Cómo se ve: zoom, espaciado de texto, alto contraste, foco y tabulador.
import { aqui, salida, prototipo, axeRuta, URL_JUEGO, URL_PROTOTIPO, REVISAR_PERMITIDO, ETIQUETAS_AXE, igual, verdadero, ejecutable, navegador, errores, abrir, con, primera, juegoSinScript, paginaDeFragmentos, auditar, pruebas, prueba } from '../ayudas.mjs';

// --- cómo se ve ----------------------------------------------------------------------------------------------------

prueba('juego: a 320 px de ancho (un zoom del 400 %) no hay desplazamiento horizontal', () => con(URL_JUEGO, { viewport: { width: 320, height: 700 } }, async (p) => {
  await p.evaluate(() => document.querySelectorAll('.jbar [data-accion=todas]').forEach((b) => b.click()));
  igual(false, await p.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth));
}));

prueba('juego: con el espaciado de texto que fija WCAG 1.4.12 no hay desbordamiento ni recortes', () => con(URL_JUEGO, {}, async (p) => {
  await p.addStyleTag({ content: '*{line-height:1.5 !important;letter-spacing:0.12em !important;word-spacing:0.16em !important} p{margin-bottom:2em !important}' });
  await p.evaluate(() => document.querySelectorAll('.jbar [data-accion=todas]').forEach((b) => b.click()));
  const r = await p.evaluate(() => ({
    desborde: document.documentElement.scrollWidth > document.documentElement.clientWidth,
    // El texto solo para lectores de pantalla (.jsr) está recortado a propósito.
    recortes: [...document.querySelectorAll('figure.citas-pos-juego *')].filter((e) => !e.classList.contains('jsr') && e.scrollWidth > e.clientWidth + 1 && getComputedStyle(e).overflow !== 'visible').length,
  }));
  igual(false, r.desborde, 'desborde horizontal:');
  igual(0, r.recortes, 'elementos recortados:');
}));

prueba('juego: en modo de alto contraste las palabras sin descubrir siguen marcadas (con un borde, que se conserva)', () => con(URL_JUEGO, { forcedColors: 'active' }, async (p) => {
  const estilo = await primera(p).locator('.jw[aria-pressed="false"]').first().evaluate((e) => { const s = getComputedStyle(e); return [s.borderBottomStyle, s.borderBottomWidth]; });
  igual('solid', estilo[0], 'estilo del borde:');
  igual('2px', estilo[1], 'ancho del borde:');
}));

prueba('juego: el foco del teclado se ve (contorno de 2 px)', () => con(URL_JUEGO, {}, async (p) => {
  await p.keyboard.press('Tab');
  const contorno = await p.evaluate(() => { const s = getComputedStyle(document.activeElement); return [s.outlineStyle, s.outlineWidth]; });
  igual('solid', contorno[0], 'estilo del contorno:');
  igual('2px', contorno[1], 'ancho del contorno:');
}));

prueba('juego: las palabras de una frase son una sola parada de tabulador', () => con(URL_JUEGO, {}, async (p) => {
  const r = await primera(p).evaluate((fig) => {
    const t = [...fig.querySelectorAll('.jw')].map((e) => e.getAttribute('tabindex'));
    return { n: t.length, en0: t.filter((x) => x === '0').length, enMenos1: t.filter((x) => x === '-1').length };
  });
  verdadero(r.n > 3, 'la frase de prueba debería tener varias palabras');
  igual(1, r.en0, 'palabras con tabindex 0:');
  igual(r.n - 1, r.enMenos1, 'palabras con tabindex -1:');
  await p.keyboard.press('Tab');
  verdadero(await p.evaluate(() => document.activeElement.classList.contains('jw')), 'el primer Tab no llega a una palabra');
  await p.keyboard.press('Tab');
  verdadero(!(await p.evaluate(() => document.activeElement.classList.contains('jw'))), 'el segundo Tab sigue dentro de las palabras de la primera frase');
}));

prueba('juego: las teclas con Alt, Ctrl o Meta no se capturan (Alt+← es «atrás» en el navegador)', () => con(URL_JUEGO, {}, async (p) => {
  await p.evaluate(() => { window.__prevenidos = []; document.addEventListener('keydown', (e) => window.__prevenidos.push(e.defaultPrevented)); });
  await p.keyboard.press('Tab');
  for (const modificador of ['Alt', 'Control', 'Meta']) {
    await p.keyboard.down(modificador);
    await p.keyboard.press('ArrowRight');
    await p.keyboard.up(modificador);
  }
  const r = await p.evaluate(() => ({ prevenidos: window.__prevenidos.filter(Boolean).length, indice: [...document.activeElement.closest('figure').querySelectorAll('.jw')].indexOf(document.activeElement) }));
  igual(0, r.prevenidos, 'teclas con modificador que el juego impidió:');
  igual(0, r.indice, 'el foco no debería moverse con un modificador:');
}));

prueba('juego: las flechas, Inicio y Fin mueven el foco entre las palabras', () => con(URL_JUEGO, {}, async (p) => {
  const indice = () => p.evaluate(() => { const f = document.activeElement.closest('figure'); return [...f.querySelectorAll('.jw')].indexOf(document.activeElement); });
  await p.keyboard.press('Tab');
  igual(0, await indice(), 'primera palabra:');
  await p.keyboard.press('ArrowRight');
  igual(1, await indice(), 'tras →:');
  await p.keyboard.press('ArrowDown');
  igual(2, await indice(), 'tras ↓:');
  await p.keyboard.press('ArrowLeft');
  igual(1, await indice(), 'tras ←:');
  await p.keyboard.press('End');
  const ultima = await indice();
  verdadero(ultima > 2, 'Fin debería ir a la última palabra');
  await p.keyboard.press('ArrowRight');
  igual(ultima, await indice(), 'más allá de la última se queda:');
  await p.keyboard.press('Home');
  igual(0, await indice(), 'tras Inicio:');
  // La palabra activa es la que sigue en el orden de tabulación al volver.
  await p.keyboard.press('ArrowRight');
  await p.keyboard.press('Space');
  igual('true', await p.evaluate(() => document.activeElement.getAttribute('aria-pressed')), 'Espacio descubre la palabra con el foco:');
}));
