// Pueblos que le faltaban al catálogo para que la cobertura por país tuviera ropa propia (ver `src/cobertura.js`):
// centroamericanos, africanos de la costa atlántica, ucranianos, moldavos, luxemburgueses, malteses y maldivos.
// Todos de confianza baja y con nota: son imágenes genéricas hechas con prendas del catálogo, sin fuente.

import { E, MED, CLARO, MESTIZO } from '../constructores.js';

export const ETNIAS_COBERTURA = [
  E('centroamericano', 'Centroamericano (ladino y mestizo)', { grupo: 'Latinoamérica', regiones: 'latinoamerica-moderna hispanoamerica-colonial', prefijos: 'centroam', pieles: 'clara-calida oliva-clara oliva canela bronce', cabellos: MESTIZO, peinados: 'corto trenzas-dos recogido', barba: 0.4, altura: [150, 164], conf: 'baja' }),
  E('africano-atlantico', 'Africano de la costa atlántica (Senegambia a Angola)', { grupo: 'África subsahariana', regiones: 'africa-oeste', prefijos: 'afatl', pieles: 'castana ebano-claro ebano ebano-profundo', cabellos: [['negro', 10]], peinados: 'rapado corto trenzas-dos rizos', barba: 0.35, altura: [158, 172], conf: 'baja', nota: 'Cientos de pueblos con ropa muy distinta: es una imagen genérica de la costa atlántica, no la de un pueblo concreto.' }),
  E('ucraniano', 'Ucraniano', { grupo: 'Europa', regiones: 'eslavo europa-campesina', prefijos: 'ucrani', pieles: 'porcelana clara clara-calida', cabellos: CLARO, peinados: 'corto trenzas-dos corona-trenzas', barba: 0.4, altura: [162, 175], conf: 'baja' }),
  E('moldavo', 'Moldavo', { grupo: 'Europa', regiones: 'eslavo europa-campesina', prefijos: 'moldav', pieles: 'porcelana clara clara-calida', cabellos: MED, peinados: 'corto trenzas-dos recogido', barba: 0.4, altura: [160, 173], conf: 'baja' }),
  E('luxemburgues', 'Luxemburgués', { grupo: 'Europa', regiones: 'europa-campesina europa-xix', prefijos: 'luxemburg', pieles: 'porcelana clara', cabellos: CLARO, peinados: 'corto recogido', barba: 0.4, altura: [164, 177], conf: 'baja' }),
  E('maltes', 'Maltés', { grupo: 'Europa', regiones: 'europa-campesina', prefijos: 'maltes', pieles: 'clara-calida oliva-clara oliva', cabellos: MED, peinados: 'corto recogido', barba: 0.45, altura: [158, 171], conf: 'baja' }),
  E('andino-mestizo', 'Andino mestizo (Bolivia y Ecuador)', { grupo: 'Pueblos andinos', regiones: 'andes', prefijos: 'andin', pieles: 'clara-calida oliva-clara oliva canela bronce cobre', cabellos: MESTIZO, peinados: 'corto trenzas-dos recogido', barba: 0.2, altura: [150, 163], conf: 'baja' }),
  E('indochino', 'Camboyano y laosiano (khmer y lao)', { grupo: 'Sudeste asiático', regiones: 'sudeste-asiatico sudeste-regional', prefijos: 'indochin', pieles: 'oliva canela bronce cobre', cabellos: [['negro', 8], ['negro-azulado', 2]], peinados: 'corto recogido trenza-una', barba: 0.1, altura: [152, 165], conf: 'baja', nota: 'Imagen genérica de la ropa de diario; no distingue entre khmer, lao ni otros pueblos de la región.' }),
  E('maldivo', 'Maldivo (dhivehi)', { grupo: 'Asia', regiones: 'asia-sur-regional', prefijos: 'maldiv', pieles: 'canela bronce cobre castana', cabellos: [['negro', 8], ['negro-azulado', 1], ['castano-oscuro', 1]], peinados: 'recogido corto', barba: 0.3, altura: [150, 163], conf: 'baja', nota: 'Estatura estimada por semejanza con el sur de la India y Sri Lanka, no medida.' }),
];
