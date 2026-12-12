// El comportamiento de «Adivina la categoría»: revelar, ocultar, teclado y sin JavaScript.
import { aqui, salida, prototipo, axeRuta, URL_JUEGO, URL_PROTOTIPO, REVISAR_PERMITIDO, ETIQUETAS_AXE, igual, verdadero, ejecutable, navegador, errores, abrir, con, primera, juegoSinScript, paginaDeFragmentos, auditar, pruebas, prueba } from '../ayudas.mjs';

// --- el comportamiento del juego -------------------------------------------------------------------------------

prueba('juego: al empezar nada está revelado, la leyenda no se anuncia y se ven la ayuda y los controles', () => con(URL_JUEGO, {}, async (p) => {
  const f = primera(p);
  const palabras = await f.locator('.jw').count();
  verdadero(palabras >= 6, 'la primera frase debía tener al menos 6 palabras etiquetadas');
  igual(palabras, await f.locator('[role=button].jw[aria-pressed="false"]').count(), 'todas deben ser botones sin pulsar:');
  igual(0, await f.locator('.jw[aria-label]').count(), 'ninguna debe tener nombre accesible con la categoría todavía:');
  igual(true, await f.locator('.jleyenda').evaluate((e) => e.hidden), 'una leyenda vacía debe ocultarse entera:');
  igual(true, await f.locator('.jayuda').isVisible(), 'la ayuda:');
  igual(true, await f.locator('.jbar').isVisible(), 'los controles:');
  igual(`Descubiertas 0 de ${palabras}.`, (await f.locator('.jestado').textContent()).trim());
}));

prueba('juego: pulsar una palabra revela su color, su categoría, su nombre accesible y la leyenda', () => con(URL_JUEGO, {}, async (p) => {
  const f = primera(p);
  const palabra = f.locator('.jw').first();
  const texto = (await palabra.textContent()).trim();
  const nombre = await palabra.getAttribute('data-nombre');
  const gris = await palabra.evaluate((e) => getComputedStyle(e).color);
  await palabra.click();
  igual('true', await palabra.getAttribute('aria-pressed'));
  igual(`${texto}, ${nombre}`, await palabra.getAttribute('aria-label'), 'nombre accesible:');
  verdadero((await palabra.evaluate((e) => getComputedStyle(e).color)) !== gris, 'al revelarla debe cambiar de color');
  igual(false, await f.locator('.jleyenda').evaluate((e) => e.hidden), 'la leyenda debe aparecer:');
  igual(1, await f.locator('.jleyenda li:not([hidden])').count());
  verdadero((await f.locator('.jestado').textContent()).startsWith(`${texto}: ${nombre}.`), 'el aviso debe decir qué se descubrió');
}));

prueba('juego: dos palabras de la misma categoría comparten una entrada de leyenda, que sigue hasta ocultar la última', () => con(URL_JUEGO, {}, async (p) => {
  const f = primera(p);
  const indices = await f.locator('.jw').evaluateAll((ws) => {
    const vistos = {};
    for (let i = 0; i < ws.length; i++) {
      const c = ws[i].dataset.c;
      if (vistos[c] !== undefined) { return [vistos[c], i]; }
      vistos[c] = i;
    }
    return null;
  });
  verdadero(indices !== null, 'la primera frase debía tener dos palabras de la misma categoría');
  const [a, b] = indices.map((i) => f.locator('.jw').nth(i));
  await a.click();
  await b.click();
  igual(1, await f.locator('.jleyenda li:not([hidden])').count(), 'una sola entrada:');
  await a.click();
  igual(1, await f.locator('.jleyenda li:not([hidden])').count(), 'sigue mientras quede una revelada:');
  await b.click();
  igual(0, await f.locator('.jleyenda li:not([hidden])').count(), 'desaparece con la última:');
}));

prueba('juego: Intro revela y Espacio oculta, desde el teclado', () => con(URL_JUEGO, {}, async (p) => {
  const palabra = primera(p).locator('.jw').first();
  await palabra.focus();
  await p.keyboard.press('Enter');
  igual('true', await palabra.getAttribute('aria-pressed'), 'tras Intro:');
  await p.keyboard.press('Space');
  igual('false', await palabra.getAttribute('aria-pressed'), 'tras Espacio:');
}));

prueba('juego: «Descubrir todas» y «Volver a ocultar»', () => con(URL_JUEGO, {}, async (p) => {
  const f = primera(p);
  const total = await f.locator('.jw').count();
  await f.getByRole('button', { name: 'Descubrir todas' }).click();
  igual(total, await f.locator('.jw[aria-pressed="true"]').count());
  igual('¡Descubiertas todas las palabras!', (await f.locator('.jestado').textContent()).trim());
  await f.getByRole('button', { name: 'Volver a ocultar' }).click();
  igual(total, await f.locator('.jw[aria-pressed="false"]').count());
  igual(0, await f.locator('.jw[aria-label]').count(), 'al ocultar se quita la categoría del nombre accesible:');
  verdadero((await f.locator('.jestado').textContent()).startsWith('Todas ocultas.'), 'el aviso al ocultar');
}));

prueba('juego: la frase entera está disponible como texto para quien usa un lector de pantalla', () => con(URL_JUEGO, {}, async (p) => {
  const f = primera(p);
  const [lectura, frase] = await Promise.all([f.locator('.jsr').textContent(), f.locator('blockquote').textContent()]);
  igual(frase, lectura);
  igual(1, await f.locator('.jsr').count());
}));

prueba('juego sin JavaScript: la leyenda sale completa, la ayuda y los controles esperan, y nada finge ser un botón', () => con(URL_JUEGO, { javaScriptEnabled: false }, async (p) => {
  const f = primera(p);
  verdadero((await f.locator('.jleyenda li:not([hidden])').count()) >= 3, 'la leyenda debe verse completa');
  igual(false, await f.locator('.jayuda').isVisible(), 'la ayuda:');
  igual(false, await f.locator('.jbar').isVisible(), 'los controles:');
  igual(0, await f.locator('[role=button]').count(), 'ningún elemento debe fingir ser un botón:');
  igual(0, await f.locator('.jsr').count(), 'la frase aparte solo la crea el script:');
  verdadero((await f.locator('.jw').first().evaluate((e) => getComputedStyle(e).textDecorationLine)) !== 'none', 'las palabras salen con su marca');
}));

