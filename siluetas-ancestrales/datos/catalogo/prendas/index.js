// Catálogo de prendas. Cada una es una plantilla (src/ropa/plantillas/) con sus parámetros, la ranura donde se
// pone y qué color de la paleta del atuendo usa en cada papel: A = principal, B = secundario, C = ribete,
// D = detalle. Las fechas y regiones viven en los atuendos (atuendos/), no aquí.

import { PRENDAS_BASE } from './base.js';
import { PRENDAS_AMPLIADAS } from './ampliacion.js';
import { PRENDAS_SIGLO20 } from './siglo20.js';
import { PRENDAS_ASIA_AFRICA_OCEANIA } from './asia-africa-oceania.js';
import { PRENDAS_MODA } from './moda.js';
import { PRENDAS_PUEBLOS } from './pueblos.js';

export const PRENDAS = [
  ...PRENDAS_BASE,
  ...PRENDAS_AMPLIADAS,
  ...PRENDAS_SIGLO20,
  ...PRENDAS_ASIA_AFRICA_OCEANIA,
  ...PRENDAS_MODA,
  ...PRENDAS_PUEBLOS,
];

export const PRENDAS_POR_ID = Object.fromEntries(PRENDAS.map((p) => [p.id, p]));
