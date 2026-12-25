'use strict';

// La página en Chromium (Playwright): que calcule de verdad, que la casilla del estilo antiguo aparezca y desaparezca
// cuando toca, que los avisos de cúspide y los errores se vean, que no salga nada de la máquina, que no haya errores en la
// consola, que no desborde a 320 px y que axe-core no encuentre violaciones (claro y oscuro). Cada escenario está en
// escenarios/; este archivo los corre en orden, sobre la misma página.
//
//   node pruebas/navegador/pagina.js
//
// Necesita el paquete playwright y axe-core (en la CI se instalan; en las sesiones en la nube,
// NODE_PATH=$(npm root -g) node pruebas/navegador/pagina.js) y Chromium. Si la variable CHROMIUM apunta a un ejecutable, se usa ese.

let playwright;
let axe;
try {
  playwright = require('playwright');
  axe = require('axe-core');
} catch (e) {
  console.error('Faltan playwright o axe-core: npm i --no-save playwright axe-core');
  process.exit(2);
}

const { abrir, llenar, filas, paso } = require('./ayudas.js');
const calculoCorriente = require('./escenarios/calculo-corriente.js');
const estiloAntiguo = require('./escenarios/estilo-antiguo.js');
const cuspidesYZodiacos = require('./escenarios/cuspides-y-zodiacos.js');
const cielo = require('./escenarios/cielo.js');
const lugar = require('./escenarios/lugar.js');
const nombres = require('./escenarios/nombres.js');
const adopcion = require('./escenarios/adopcion.js');
const erroresYPrivacidad = require('./escenarios/errores-y-privacidad.js');
const accesibilidad = require('./escenarios/accesibilidad.js');

async function principal() {
  const opciones = {};
  if (process.env.CHROMIUM) opciones.executablePath = process.env.CHROMIUM;
  const navegador = await playwright.chromium.launch(opciones);

  const contexto = await navegador.newContext({ viewport: { width: 1100, height: 800 } });
  const { pagina, errores, peticiones } = await abrir(contexto);
  const ayudas = { pagina, paso, llenar, filas };
  await calculoCorriente(ayudas);
  await estiloAntiguo(ayudas);
  await cuspidesYZodiacos(ayudas);
  await cielo(ayudas);
  await lugar(ayudas);
  await adopcion(ayudas);
  await erroresYPrivacidad({ ...ayudas, peticiones, errores });
  await contexto.close();

  await nombres({ navegador, abrir, paso });
  await accesibilidad({ navegador, abrir, llenar, paso, axe });

  await navegador.close();
  console.log('OK: la página funciona en Chromium.');
}

principal().catch((e) => {
  console.error(e);
  process.exit(1);
});
