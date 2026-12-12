'use strict';

// La tabla de características (datos/generado/caracteristicas.md), por categoría.

const { ajustarDerivados } = require('./derivados.js');
const { filaPlaneta, filaLuna, filaSol } = require('./filas-de-tabla.js');

function generarMarkdown(datos) {
  const astros = datos.astros.map(ajustarDerivados);
  const padres = {};
  for (const a of astros) padres[a.id] = a.nombre;
  const por = categoria => astros.filter(a => a.categoria === categoria);

  const lineas = [];
  lineas.push('<!-- Generado por herramientas/generar.js desde datos/estatico/astros.json: no lo edites a mano. -->');
  lineas.push('# Características de los astros');
  lineas.push('');
  lineas.push(`Versión de los datos: ${datos.version}. ${datos.nota}`);
  lineas.push('');
  lineas.push('## Planetas');
  lineas.push('');
  lineas.push('| Planeta | Tipo | Radio medio (km) | Masa (kg) | Densidad (kg/m³) | Gravedad en la superficie (m/s²) | Rotación | Inclinación del eje (°) | Año (días terrestres) | Temperatura media (K) | Lunas conocidas | Anillos | Atmósfera |');
  lineas.push('|---|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|---|---|');
  for (const a of por('planeta')) lineas.push(filaPlaneta(a));
  lineas.push('');
  lineas.push('Rotación negativa = sentido retrógrado. Las densidades y gravedades salen de la masa y el radio con G = 6,674 × 10⁻¹¹. Plutón, Ceres, Eris y Makemake son planetas enanos. La inclinación del eje de Eris y Makemake no se conoce bien («—»), y la rotación de Eris es poco precisa. Venus, Urano y Plutón traen la inclinación del eje mayor de 90° y, además, la rotación negativa: son dos maneras de decir lo mismo (giro retrógrado). «Lunas conocidas» son las cifras de NASA de abril de 2025 (Júpiter 95, Saturno 274, Urano 28 y Neptuno 16); el recuento sigue creciendo y la prensa de 2026 habla de más de 100 lunas en Júpiter y cerca de 290 en Saturno (sin confirmar).');
  lineas.push('');
  lineas.push('## Lunas');
  lineas.push('');
  lineas.push('| Luna | Cuerpo padre | Radio medio (km) | Masa (kg) | Gravedad (m/s²) | Rotación | Órbita (días) | Distancia al padre (km) | Temperatura media (K) | Atmósfera |');
  lineas.push('|---|---|---:|---:|---:|---:|---:|---:|---:|---|');
  for (const a of por('luna')) lineas.push(filaLuna(a, padres));
  lineas.push('');
  lineas.push('Las lunas de Marte son pequeñas e irregulares. Todas las lunas de la tabla giran sincronizadas con su órbita: su rotación es igual a su periodo orbital (la tabla muestra las dos columnas, y una prueba comprueba que coincidan). Tritón orbita en sentido retrógrado, y Caronte gira a la par de Plutón, que gira de forma retrógrada: por eso su rotación sale negativa. Las temperaturas de las lunas pequeñas son aproximadas.');
  lineas.push('');
  lineas.push('## Soles');
  lineas.push('');
  lineas.push('| Estrella | Constelación | Signo zodiacal | Tipo espectral | Radio (R☉) | Radio (km) | Masa (M☉) | Temperatura superficial (K) | Distancia | Edad aprox. (mil millones de años) | Incertidumbre del radio |');
  lineas.push('|---|---|---|---|---:|---:|---:|---:|---:|---:|---|');
  for (const a of por('sol')) lineas.push(filaSol(a));
  lineas.push('');
  lineas.push('R☉ y M☉ son el radio y la masa del Sol. Signo zodiacal: el de la constelación zodiacal a la que pertenece la estrella. La edad queda en «—» cuando no hay un dato fiable. El radio de Betelgeuse, Antares, Polaris y Deneb es poco preciso: cambia según el método de medida. El color de cada estrella en el visor es ilustrativo: la temperatura fija su familia (azul, blanca, amarilla, naranja o roja) y se exagera la saturación para distinguirlas.');
  lineas.push('');
  return lineas.join('\n');
}

module.exports = { generarMarkdown };
