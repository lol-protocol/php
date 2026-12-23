'use strict';

// Lo que comparten las pruebas en Chromium: cargar Playwright, abrir el navegador, la dirección de
// la aplicación, juntar los errores de la página y salir con un código distinto de 0 si algo falla.

const path = require('node:path');

const URL_APP = 'file://' + path.resolve(__dirname, '..', '..', 'index.html');

/** require (o require.resolve, con `soloRuta`) de un paquete que se instala aparte; si falta, lo dice y sale con 2. */
function exigir(paquete, soloRuta) {
  try {
    return soloRuta ? require.resolve(paquete) : require(paquete);
  } catch (e) {
    const nombre = paquete.split('/')[0];
    console.error('Falta el paquete ' + nombre + ': npm i --no-save ' + nombre);
    process.exit(2);
  }
}

/** Abre Chromium (el de la variable CHROMIUM, si está). Con `sonido`, el audio arranca sin un gesto de la persona. */
function abrir(sonido) {
  const opciones = sonido ? { args: ['--autoplay-policy=no-user-gesture-required'] } : {};
  if (process.env.CHROMIUM) opciones.executablePath = process.env.CHROMIUM;
  return exigir('playwright').chromium.launch(opciones);
}

/**
 * La lista (que se va llenando) de errores de la página: los que nadie atrapó y, si se pasa
 * `deConsola`, el texto que esa función devuelva para cada mensaje de la consola.
 */
function juntarErrores(pagina, deConsola, errores) {
  const lista = errores || [];
  pagina.on('pageerror', function (e) { lista.push(e.message); });
  if (deConsola) {
    pagina.on('console', function (m) {
      const texto = deConsola(m);
      if (texto) lista.push(texto);
    });
  }
  return lista;
}

function paso(t) {
  console.log('· ' + t);
}

/** Corre la prueba; si falla, muestra el error y sale con 1. */
function correr(principal) {
  principal().catch(function (e) {
    console.error(e);
    process.exit(1);
  });
}

module.exports = { URL_APP: URL_APP, exigir: exigir, abrir: abrir, juntarErrores: juntarErrores, paso: paso, correr: correr };
