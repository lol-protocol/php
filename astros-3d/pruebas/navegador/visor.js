'use strict';

// El visor en Chromium (Playwright): que cargue sin errores ni avisos, que dibuje cada uno de los astros, que los gestos,
// el teclado y el giro funcionen, que se recupere de una pérdida del contexto WebGL, que los enlaces abran el astro que nombran y que axe-core no encuentre
// violaciones (claro y oscuro). Usa WebGL por software y no compara píxeles exactos: mide que el lienzo tenga un astro y que
// cada acción cambie la imagen. Cada escenario está en escenarios/; este archivo los corre en orden, sobre la misma página.
//
//   node pruebas/navegador/visor.js
//
// Necesita el paquete playwright y axe-core (en la CI se instalan; en las sesiones en la nube,
// NODE_PATH=$(npm root -g) node pruebas/navegador/visor.js) y Chromium. Si la variable CHROMIUM apunta a un ejecutable, se usa ese.

let playwright;
let axe;
try {
  playwright = require('playwright');
  axe = require('axe-core');
} catch (e) {
  console.error('Faltan playwright o axe-core: npm i --no-save playwright axe-core');
  process.exit(2);
}

const ayudas = require('./ayudas.js');
const cargaYRecorrido = require('./escenarios/carga-y-recorrido.js');
const gestosYTeclado = require('./escenarios/gestos-y-teclado.js');
const enlaces = require('./escenarios/enlaces.js');
const nombres = require('./escenarios/nombres.js');
const contextoPerdido = require('./escenarios/contexto-perdido.js');
const accesibilidad = require('./escenarios/accesibilidad.js');

// Movimiento reducido: el astro empieza quieto y las capturas son comparables.
const ARGUMENTOS_CONTEXTO = { reducedMotion: 'reduce' };

async function principal() {
  const opciones = { args: ayudas.ARGUMENTOS_CHROMIUM };
  if (process.env.CHROMIUM) opciones.executablePath = process.env.CHROMIUM;
  const navegador = await playwright.chromium.launch(opciones);

  const contexto = await navegador.newContext({ ...ARGUMENTOS_CONTEXTO, viewport: { width: 1000, height: 700 } });
  const { pagina, errores, peticiones } = await ayudas.abrir(contexto);
  const c = { ...ayudas, pagina, errores, peticiones };
  await cargaYRecorrido(c);
  await gestosYTeclado(c);
  await contextoPerdido(c);
  await enlaces({ ...c, contexto });
  await nombres({ ...c, contexto });
  await contexto.close();

  await accesibilidad({ ...ayudas, navegador, ARGUMENTOS_CONTEXTO, axe });

  await navegador.close();
  console.log('OK: el visor funciona en Chromium.');
}

principal().catch((e) => {
  console.error(e);
  process.exit(1);
});
