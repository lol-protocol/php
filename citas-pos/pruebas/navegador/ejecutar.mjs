// Pruebas de citas-pos en un navegador real: el comportamiento de «Adivina la categoría» y una auditoría de
// accesibilidad con axe-core. Las de PHP (../ejecutar.php) no abren un navegador y no pueden probar esto.
//
//   cd citas-pos/pruebas/navegador && npm ci && npx playwright install chromium && npm test
//
// En la nube de las sesiones, en lugar de `npx playwright install`, se usa el Chromium que ya hay: la variable
// CHROMIUM, o /opt/pw-browsers/chromium si existe.
//
// Lo que NO prueba: un lector de pantalla real, ni Firefox ni Safari, ni el correo en clientes de correo.

import { pruebas, errores, navegador } from './ayudas.mjs';
import './casos/axe.mjs';
import './casos/comportamiento.mjs';
import './casos/aspecto.mjs';

// --- ejecutar --------------------------------------------------------------------------------------------------------

let fallidas = 0;
for (const [nombre, cuerpo] of pruebas) {
  try {
    await cuerpo();
    console.log(`ok     ${nombre}`);
  } catch (error) {
    fallidas++;
    console.log(`FALLO  ${nombre}\n       ${String(error.message).split('\n')[0]}`);
  }
}
if (errores.length > 0) {
  fallidas++;
  console.log(`FALLO  ninguna página dio errores de consola\n       ${errores.slice(0, 3).join(' | ')}`);
} else {
  console.log('ok     ninguna página dio errores de consola');
}
await navegador.close();
console.log(`${pruebas.length + 1 - fallidas} de ${pruebas.length + 1} pruebas pasan.`);
process.exit(fallidas === 0 ? 0 : 1);

