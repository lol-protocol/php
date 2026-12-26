// Gestos en que las dos manos se buscan: juntas, en plegaria, cruzadas, sujetando la muñeca, sobre el pecho o pensativo.

import { lerp } from '../../nucleo/numeros.js';

export function gestosJuntos({ w, y, H }, { S0, codoEn, conMano }) {
  // Manos juntas al frente (a la cintura o, en plegaria, al pecho), brazos cruzados sobre el pecho y manos en jarras: afectan a los dos brazos.
  const brazoJuntas = (alto = false) => {
    // `alto`: las manos juntas a la altura del pecho (plegaria); si no, a la de la cintura.
    const codo = alto ? codoEn(0.04, 0.55) : codoEn(0.024, 0.8);
    const mun = alto ? [w.pecho * 0.1, y.pecho + H * 0.03] : [w.cintura * 0.12, y.cintura + (y.cadera - y.cintura) * 0.45];
    return conMano('juntas', codo, mun);
  };
  const brazoCruzado = (orden) => {
    const codo = [S0[0] + H * 0.036, lerp(y.pecho, y.cintura, 0.55) + orden * H * 0.006];
    const mun = [-w.pecho * (0.62 - orden * 0.08), y.pecho + H * (0.03 + orden * 0.012)];
    return conMano('cruzado', codo, mun);
  };
  // Una mano sujeta la muñeca de la otra, delante del vientre (`orden` 1: la que sujeta, un poco más arriba y afuera).
  const brazoMuneca = (orden) => {
    const codo = codoEn(0.018, 0.88);
    const mun = [w.cintura * (orden ? 0.42 : 0.2), y.cadera - H * (orden ? 0.022 : 0.012)];
    return conMano('juntas', codo, mun, { caida: 0.8 });
  };
  // Las dos manos sobre el pecho, una encima de la otra (`orden` 1: la de encima).
  const brazoPechoCruzado = (orden) => {
    const codo = codoEn(0.034, 0.6);
    const mun = [w.pecho * 0.26, y.pecho + H * (orden ? 0.014 : 0.03)];
    return conMano('pecho', codo, mun);
  };
  // El antebrazo cruzado bajo el pecho que sostiene el codo del otro brazo (la pose pensativa).
  const brazoSosten = () => {
    const codo = codoEn(0.022, 0.86, y.pecho);
    const mun = [-w.pecho * 0.5, y.cintura - H * 0.002];
    return conMano('cruzado', codo, mun);
  };

  return { brazoJuntas, brazoCruzado, brazoMuneca, brazoPechoCruzado, brazoSosten };
}
