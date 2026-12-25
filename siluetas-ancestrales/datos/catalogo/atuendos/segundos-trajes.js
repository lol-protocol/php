// Segundo traje (mujer y hombre) de pueblos que solo tenían uno: el de pesca, el de fiesta o el de las islas.
// Confianza baja y sin fuente: son tipos conocidos armados con prendas del catálogo, sin sus bordados ni cortes propios.

import { A, BL, CLAROS } from '../constructores.js';

const NOTA = 'Traje genérico armado con prendas del catálogo; no reproduce bordados ni variantes locales. Revisar con fuentes antes de publicar.';
const PIEL_GRIEGA = 'clara-calida oliva-clara oliva';
const otro = (id, nombre, epoca, sexo, prendas, colores, extra) => A(id, nombre, 'europa-campesina', epoca, sexo, 'baja', prendas, colores, { pieles: CLAROS, conf: 'baja', nota: NOTA, ...extra });

export const ATUENDOS_SEGUNDOS = [
	otro('irlandes-pescador', 'Pescador irlandés con jersey de punto', [1900, 1960], 'm', 'sueter-lana pantalon-recto botas-cuero', { A: 'crudo lana-clara azul-marino', B: 'lana-parda lana-negra', C: 'lana-negra', D: 'cobre' }, { peinados: 'corto', barbas: 'barba-corta ninguna bigote', tocados: 'gorra-plana boina' }),
	otro('irlandesa-pescadora', 'Mujer de pescador irlandés con chal', [1850, 1950], 'f', 'blusa-campesina falda-larga chal-lana descalzo', { A: 'rojo-granza rojo-cochinilla', B: 'crudo lana-parda', C: 'lana-negra', D: 'cobre' }, { peinados: 'recogido trenza-una', tocados: 'ninguno panuelo' }),
	otro('neerlandes-pescador', 'Pescador neerlandés de calzón ancho', [1800, 1950], 'm', 'camisa-blanca chaqueta-corta bragas-holgadas calzas-largas zuecos', { A: 'lana-negra azul-marino', B: 'rojo-granza blanco-lino', C: 'lana-negra', D: 'plata' }, { peinados: 'corto', barbas: 'ninguna barba-corta', tocados: 'gorra-plana gorro-lana' }),
	otro('neerlandesa-fiesta', 'Neerlandesa de fiesta con delantal bordado', [1800, 1950], 'f', 'blusa-campesina corpino falda-larga delantal-bordado zuecos', { A: 'lana-negra azul-marino', B: BL, C: 'rojo-granza', D: 'oro plata' }, { peinados: 'recogido', tocados: 'panuelo ninguno' }),
	otro('escandinavo-fiesta', 'Escandinavo de fiesta con calzón a la rodilla', [1750, 1900], 'm', 'camisa-blanca chaleco-corto calzones-rodilla calzas-largas zapatos-hebilla', { A: 'rojo-granza azul-marino verde-botella', B: BL, C: 'lana-negra', D: 'plata' }, { peinados: 'corto bob', barbas: 'ninguna', tocados: 'sombrero-ala-ancha gorro-lana' }),
	otro('escandinava-fiesta', 'Escandinava de fiesta con corpiño', [1750, 1950], 'f', 'blusa-campesina corpino falda-larga delantal-blanco gargantilla zapatos-hebilla', { A: 'rojo-granza azul-marino', B: BL, C: 'lana-negra', D: 'plata' }, { peinados: 'trenzas-dos corona-trenzas', tocados: 'ninguno corona' }),
	otro('griego-moderno-isleno', 'Isleño griego de calzón ancho', [1750, 1950], 'm', 'camisa-blanca chaleco-corto bragas-holgadas faja-huasa zapatos-cuero', { A: 'azul-marino lana-negra', B: BL, C: 'rojo-granza', D: 'cobre' }, { peinados: 'corto', barbas: 'bigote', tocados: 'fez ninguno', pieles: PIEL_GRIEGA }),
	otro('griego-moderno-islena', 'Isleña griega de fiesta', [1750, 1950], 'f', 'blusa-campesina chaleco-corto falda-plisada collar-cuentas zapatos-cuero', { A: 'rojo-granza azul-marino verde-botella', B: BL, C: 'rojo-granza', D: 'oro' }, { peinados: 'recogido trenza-una', tocados: 'panuelo velo', pieles: PIEL_GRIEGA }),
];
