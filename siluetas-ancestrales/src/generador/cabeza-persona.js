// Cabeza de la persona: peinado, barba, tocado y rostro, según el atuendo, la etnia, la edad y el sexo.

import { MANDIBULAS_ID, PEINADOS, TOCADOS } from '../figura/cabeza/cabeza.js';

/** Devuelve { estilo, barbaId, tocado, rostro }. `pal` es la paleta de la persona (los tocados toman sus colores). */
export function armarCabeza(opc, atuendo, azar, { etnia, sexo, edad, pal }) {
  const ah = azar.hijo('cabeza');
  const peinadosEtnia = etnia ? atuendo.peinados.filter((p) => etnia[0].e.peinados.includes(p)) : [];
  const peinadoId = opc.peinado ?? ah.elegir(peinadosEtnia.length ? peinadosEtnia : atuendo.peinados);
  let estilo = PEINADOS[peinadoId] ? peinadoId : 'corto'; // un peinado del atuendo que no exista se cambia por 'corto'; el pedido a mano ya se validó
  // Los mayores a veces pierden el pelo; la tonsura y las pelucas no se tocan.
  if (!opc.peinado && edad > 55 && sexo === 'm' && !['tonsura', 'peluca-barroca', 'peluca-egipcia'].includes(estilo) && ah.bool(0.25)) estilo = 'calvo';
  const quiereBarba = opc.barba === undefined ? true : opc.barba;
  let barbaId = 'ninguna';
  if (sexo === 'm' && edad >= 17 && quiereBarba) {
    if (typeof opc.barba === 'string') barbaId = opc.barba;
    else if (etnia) {
      const prob = etnia.reduce((t, x) => t + x.e.barba * x.peso, 0);
      const con = atuendo.barbas.filter((b) => b !== 'ninguna');
      barbaId = con.length && ah.bool(prob) ? ah.elegir(con) : 'ninguna';
    } else barbaId = ah.elegir(atuendo.barbas);
    if (typeof opc.barba !== 'string' && edad < 22 && ah.bool(0.6)) barbaId = 'ninguna';
  }
  const tocadoId = opc.tocado ?? ah.elegir(atuendo.tocados);
  const tocado = tocadoId && tocadoId !== 'ninguno' && TOCADOS[tocadoId]
    ? { id: tocadoId, colores: { principal: pal.A ?? '#c9b99a', secundario: pal.C ?? pal.B ?? '#8a6a3a', detalle: pal.D ?? '#caa24a' } }
    : null;
  if (tocado && (tocado.id === 'diadema' || tocado.id === 'corona' || tocado.id === 'trarilonko')) {
    tocado.colores.principal = pal.D ?? tocado.colores.principal;
    tocado.colores.secundario = pal.B ?? tocado.colores.secundario;
  }
  if (tocado && ['trarilonko'].includes(tocado.id)) tocado.colores.principal = '#b9bec6';

  const rostro = { ancho: 0.96 + ah.n() * 0.12, mandibula: ah.elegir(MANDIBULAS_ID), rasgos: !!opc.rasgos };
  return { estilo, barbaId, tocado, rostro };
}
