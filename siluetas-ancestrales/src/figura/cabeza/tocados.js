// Tocados: todos juntos, cada grupo en su archivo.
import { ADORNOS } from './tocados-adornos.js';
import { GORROS } from './tocados-gorros.js';
import { SOMBREROS } from './tocados-sombreros.js';
import { TELAS } from './tocados-telas.js';

export const TOCADOS = {
  ninguno: () => ({ atras: [], frente: [] }),
  ...SOMBREROS,
  ...GORROS,
  ...TELAS,
  ...ADORNOS,
};

export const TOCADOS_ID = Object.keys(TOCADOS);
