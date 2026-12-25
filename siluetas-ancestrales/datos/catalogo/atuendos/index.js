// Atuendos completos: una combinación de prendas del catálogo (prendas/base.js) típica de una región, una época,
// un sexo y una clase social. Las épocas son años (negativos = antes de nuestra era) y aproximadas: los trajes
// duraron más que sus reglas. La paleta nombra tintes de colores/tintes.js; el generador elige uno por letra.

import { ATUENDOS_BASE } from './base.js';
import { ATUENDOS_AMPLIADOS } from './ampliacion.js';
import { ATUENDOS_SIGLO20 } from './siglo20.js';
import { ATUENDOS_ABRIGO_GALA_OFICIOS } from './abrigo-gala-oficios.js';
import { ATUENDOS_MODA } from './moda.js';
import { ATUENDOS_PUEBLOS } from './pueblos.js';
import { ATUENDOS_INFANTILES } from './infantiles.js';
import { ATUENDOS_MAYORES } from './mayores.js';
import { ATUENDOS_EPOCAS } from './epocas.js';
import { ATUENDOS_COBERTURA } from './cobertura.js';
import { ATUENDOS_SEGUNDOS } from './segundos-trajes.js';

export { REGIONES } from './regiones.js';

export const ATUENDOS = [
  ...ATUENDOS_BASE,
  ...ATUENDOS_AMPLIADOS,
  ...ATUENDOS_SIGLO20,
  ...ATUENDOS_ABRIGO_GALA_OFICIOS,
  ...ATUENDOS_MODA,
  ...ATUENDOS_PUEBLOS,
  ...ATUENDOS_INFANTILES,
  ...ATUENDOS_MAYORES,
  ...ATUENDOS_EPOCAS,
  ...ATUENDOS_COBERTURA,
  ...ATUENDOS_SEGUNDOS,
];

export const ATUENDOS_POR_ID = Object.fromEntries(ATUENDOS.map((a) => [a.id, a]));
