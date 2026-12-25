// Lo que `bin/generar.js` imprime en vez de dibujar o además: las listas del catálogo, los colores de una prenda y los avisos.

import { PEINADOS, BARBAS, TOCADOS, ATUENDOS, PRENDAS, TINTES, REGIONES, ETNIAS, listarCatalogo, distribucionColor, catalogoColores, textoDeAnio } from '../src/index.js';

const LISTAS = {
  atuendos: () => ATUENDOS.map((a) => `${a.id}\t${a.sexo}\t${a.region}\t${a.epoca.join('..')}\t${a.confianza}\t${a.nombre}`),
  etnias: () => ETNIAS.map((e) => `${e.id}\t${e.confianza}\t${e.grupo}\t${e.nombre}`),
  auditoria: () => [...ETNIAS.filter((e) => e.confianza === 'baja').map((e) => `etnia\t${e.id}\t${e.nombre}\t${e.nota}`), ...ATUENDOS.filter((a) => a.confianza === 'baja').map((a) => `atuendo\t${a.id}\t${a.nombre}\t${a.nota}`)],
  fuentes: () => [...ETNIAS.map((e) => ['etnia', e]), ...ATUENDOS.map((a) => ['atuendo', a])].map(([t, x]) => `${t}\t${x.id}\t${x.confianza}\t${x.fuente || '(sin fuente)'}`),
  regiones: () => Object.entries(REGIONES).map(([k, v]) => `${k}\t${v}`),
  prendas: () => PRENDAS.map((p) => `${p.id}\t${p.ranura}\t${p.nombre}`),
  tintes: () => TINTES.map((t) => `${t.id}\t${t.hex}\t${t.nombre}`),
  peinados: () => Object.keys(PEINADOS),
  barbas: () => Object.keys(BARBAS),
  tocados: () => Object.keys(TOCADOS),
  colores: () => PRENDAS.map((p) => `${p.id}\t${distribucionColor(p.id, 'principal').slice(0, 3).map((x) => `${x.nombre} ${x.pct.toFixed(0)}%`).join(', ')}`),
  resumen: () => Object.entries(listarCatalogo()).map(([k, v]) => `${k}\t${v}`),
};

/** `--listar`: imprime una de las listas del catálogo. */
export function listar(cual) {
  if (!Object.hasOwn(LISTAS, cual)) throw new Error(`Nada que listar con el nombre ${JSON.stringify(cual)}. Listas: ${Object.keys(LISTAS).join(', ')}.`);
  console.log(LISTAS[cual]().join('\n'));
}

/** `--colores`: los colores de una prenda, con su probabilidad. */
export function mostrarColores(prendaId, anio) {
  const prenda = PRENDAS.find((p) => p.id === prendaId);
  if (!prenda) throw new Error(`Prenda desconocida: ${prendaId}. Usa --listar prendas.`);
  console.log(`${prenda.nombre} (${prenda.id})${anio === undefined ? '' : ` en el año ${textoDeAnio(anio)}`}`);
  for (const [rol, lista] of Object.entries(catalogoColores(prendaId, { anio }))) {
    console.log(`\n  ${rol}:`);
    for (const x of lista) console.log(`    ${String(x.pct.toFixed(1)).padStart(5)} %  ${x.hex}  ${x.nombre}  [${x.origen}]`);
  }
}

/** Lo que muestra `--avisos`: estimaciones, avisos y de qué color salió cada prenda. */
export function lineasDeAvisos(p) {
  const color = (rol, x) => `${rol} ${x.nombre}${x.pct == null ? '' : ` (${x.pct} %)`}`;
  return [
    ...(p.estimaciones ?? []),
    ...(p.avisos ?? []).map((a) => `Aviso: ${a}`),
    ...(p.coloresPrendas ?? []).map((c) => `Color de ${c.nombre}: ${Object.entries(c.roles).map(([rol, x]) => color(rol, x)).join(', ')}`),
  ];
}
