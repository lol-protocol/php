#!/usr/bin/env node
// CLI: genera una silueta y la escribe en un archivo SVG o la imprime.
//   node bin/generar.js --semilla 7 --atuendo huaso -o huaso.svg
//   node bin/generar.js --region andes --anio 1500 --sexo f --edad 30
//   node bin/generar.js --nueva --estilo festivo --semilla 12 > nueva.svg
//   node bin/generar.js --listar atuendos|regiones|prendas|tintes

import { readFileSync, writeFileSync } from 'node:fs';
import { generarFamilia, generarHoja, renderizar, generarPersona, generarPersonaConRopaNueva, PEINADOS, BARBAS, TOCADOS, ATUENDOS, PRENDAS, TINTES, REGIONES, ETNIAS, listarCatalogo, distribucionColor, catalogoColores, textoDeAnio } from '../src/index.js';
import { ejecutar, leerArgumentos } from './argumentos.js';

const AYUDA = `Uso: node bin/generar.js [opciones]
  --semilla N        misma semilla, misma persona (por defecto 1)
  --atuendo ID       atuendo del catálogo (--listar atuendos)
  --region ID --anio N --clase baja|media|alta
  --etnia ID[,ID2]   pueblo o cultura; con ella se estiman región, piel, cabello, peinado, barba y estatura (--listar etnias)
  --saludo derecha|izquierda|ambas|ninguno   mano en saludo (por defecto derecha: la de la persona, a la izquierda de quien mira)
  --avisos           imprime en la salida de error lo que se estimó y los filtros que hubo que aflojar
  --sexo f|m  --edad N  --corpulencia delgada|media|robusta|corpulenta  --altura CM
  --pose casual|firme|infantil|mayor|segun-edad   casual (por defecto): cabeza inclinada, peso en una pierna, brazo libre en la cintura o el bolsillo… distinto con cada semilla; firme: simétrica; infantil, mayor o segun-edad: poses propias de cada edad
  --manos juntas|plegaria|cruzados|jarras|espalda|muneca|pecho|abiertas|pensativo   los dos brazos: manos al frente, en plegaria, brazos cruzados, en las caderas, a la espalda, una mano sujetando la otra muñeca, las dos en el pecho, brazos abiertos o pensativo (con --saludo ninguno)
  --brazo-libre abajo|cintura|bolsillo|pecho|espalda|menton|visera|extendido   --saludo-estilo alto|medio|bajo|inclinado   cómo levanta la mano el saludo
  --contorno suave   por defecto no hay bordes; 'suave' añade un borde fino y tenue
  --postura firme|relajada|abierta  --piel ID|#hex  --cabello ID|#hex
  --vista frente|espalda   de espalda la figura sale reflejada, sin rostro ni barba y sin lo que solo se ve por delante (botones, collares, delantales…)
  --familia          árbol de ascendencia en un SVG: --generaciones 1 a 4, --linaje archivo.json ({ etnia, padre: {...}, madre: {...} }), y --etnia --anio --edad --sexo --semilla de la persona
  --hoja             hoja de contacto: varias siluetas en un SVG, cada una con su semilla (--semilla:1, --semilla:2…): --cantidad 1 a 60 (12 por defecto), --columnas 1 a 12, --agrupar region|epoca (un rótulo por grupo), y --region --anio --sexo --etnia… para todas
  --compacto         SVG unos 7 % más liviano (coordenadas con 1 decimal)
  --detalle minimo|medio|alto  --rasgos  --fondo '#efe9dd'
  --vestir ID,ID,…   viste prenda por prenda (--listar prendas); los colores salen del catálogo de cada una
  --peinado ID --barba ID --tocado ID   cabeza a mano (--listar peinados|barbas|tocados)
  --nueva [--estilo sobrio|trabajo|festivo|ceremonial] [--esquema analogo|complementario|triada|monocromo|tierra|festivo]
  --colores ID       catálogo de colores de una prenda, con el % de cada color (usa --anio para quitar tintes que aún no existían)
  --colores-modo atuendo   los colores salen de la paleta del atuendo en vez de los perfiles de cada prenda
  --listar atuendos|regiones|etnias|prendas|tintes|colores|peinados|barbas|tocados|resumen|auditoria|fuentes   (auditoria: lo que conviene revisar con fuentes del propio pueblo; fuentes: la referencia de cada etnia y atuendo, o «(sin fuente)»)
  -o archivo.svg`;

const OPCIONES = {
  booleanas: ['avisos', 'compacto', 'familia', 'hoja', 'nueva', 'rasgos'],
  conValor: ['agrupar', 'altura', 'anio', 'atuendo', 'barba', 'brazo-libre', 'cabello', 'cantidad', 'clase', 'colores', 'colores-modo', 'columnas', 'contorno', 'corpulencia', 'detalle', 'edad', 'esquema', 'estilo', 'etnia',
    'fondo', 'generaciones', 'linaje', 'listar', 'manos', 'o', 'peinado', 'piel', 'pose', 'postura', 'region', 'saludo', 'saludo-estilo', 'semilla', 'sexo', 'tocado', 'vestir', 'vista'],
};
/** Opciones que solo sirven con otra: sin ella se ignorarían. */
const SOLO_CON = { agrupar: ['hoja'], cantidad: ['hoja'], columnas: ['hoja'], generaciones: ['familia'], linaje: ['familia'], esquema: ['nueva', 'estilo'] };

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
function listar(cual) {
  if (!Object.hasOwn(LISTAS, cual)) throw new Error(`Nada que listar con el nombre ${JSON.stringify(cual)}. Listas: ${Object.keys(LISTAS).join(', ')}.`);
  console.log(LISTAS[cual]().join('\n'));
}

/** `--colores`: los colores de una prenda, con su probabilidad. */
function mostrarColores(prendaId, anio) {
  const prenda = PRENDAS.find((p) => p.id === prendaId);
  if (!prenda) throw new Error(`Prenda desconocida: ${prendaId}. Usa --listar prendas.`);
  console.log(`${prenda.nombre} (${prenda.id})${anio === undefined ? '' : ` en el año ${textoDeAnio(anio)}`}`);
  for (const [rol, lista] of Object.entries(catalogoColores(prendaId, { anio }))) {
    console.log(`\n  ${rol}:`);
    for (const x of lista) console.log(`    ${String(x.pct.toFixed(1)).padStart(5)} %  ${x.hex}  ${x.nombre}  [${x.origen}]`);
  }
}

/** Lo que muestra `--avisos`: estimaciones, avisos y de qué color salió cada prenda. */
function lineasDeAvisos(p) {
  const color = (rol, x) => `${rol} ${x.nombre}${x.pct == null ? '' : ` (${x.pct} %)`}`;
  return [
    ...(p.estimaciones ?? []),
    ...(p.avisos ?? []).map((a) => `Aviso: ${a}`),
    ...(p.coloresPrendas ?? []).map((c) => `Color de ${c.nombre}: ${Object.entries(c.roles).map(([rol, x]) => color(rol, x)).join(', ')}`),
  ];
}

/** `--linaje`: el objeto de un archivo JSON. */
function leerLinaje(ruta) {
  let texto, linaje;
  try { texto = readFileSync(ruta, 'utf8'); } catch (e) { throw new Error(`No se pudo leer ${ruta}.`, { cause: e }); }
  try { linaje = JSON.parse(texto); } catch (e) { throw new Error(`${ruta} no es JSON válido: ${e.message}`, { cause: e }); }
  if (linaje === null || typeof linaje !== 'object' || Array.isArray(linaje)) throw new Error(`${ruta} debe ser un objeto: { etnia, padre: {...}, madre: {...} }.`);
  return linaje;
}

/** `--vestir`: los ids de una lista con comas. Vacía es un error: sin prendas saldría un atuendo cualquiera. */
function idsDePrendas(lista) {
  const ids = lista.split(',').map((x) => x.trim()).filter(Boolean);
  if (!ids.length) throw new Error('--vestir necesita al menos una prenda (usa --listar prendas).');
  return ids;
}

const sinVacios = (o) => Object.fromEntries(Object.entries(o).filter(([, v]) => v !== undefined));
/** Un número si lo parece; si no, el texto tal cual (`--corpulencia 1.2` o `--corpulencia robusta`). */
const numeroOTexto = (v) => (v === undefined || v.trim() === '' || Number.isNaN(Number(v)) ? v : Number(v));

/** Las opciones de la biblioteca que salen de los argumentos. */
function opcionesDePersona({ val, num, flag }) {
  const partesDePose = sinVacios({ manos: val('manos'), brazoLibre: val('brazo-libre'), saludoEstilo: val('saludo-estilo') });
  const poseAMano = Object.keys(partesDePose).length > 0;
  if (poseAMano && val('pose') !== undefined && val('pose') !== 'casual') throw new Error(`--pose ${val('pose')} no se combina con --manos, --brazo-libre ni --saludo-estilo.`);
  return sinVacios({
    semilla: numeroOTexto(val('semilla')) ?? 1,
    sexo: val('sexo'), edad: num('edad'), altura: num('altura'), corpulencia: numeroOTexto(val('corpulencia')), postura: numeroOTexto(val('postura')),
    atuendo: val('atuendo'), region: val('region'), anio: num('anio'), clase: val('clase'), etnia: val('etnia'),
    piel: val('piel'), cabello: val('cabello'), peinado: val('peinado'), barba: val('barba'), tocado: val('tocado'),
    vestir: flag('vestir') ? idsDePrendas(val('vestir')) : undefined, colores: val('colores-modo'),
    ropaNueva: flag('nueva') || val('estilo') !== undefined || undefined, estilo: val('estilo'), esquema: val('esquema'),
    pose: poseAMano ? partesDePose : val('pose'), saludo: val('saludo'), vista: val('vista'),
    detalle: val('detalle'), contorno: val('contorno'), fondo: val('fondo'), rasgos: flag('rasgos') || undefined, compacto: flag('compacto') || undefined,
  });
}

ejecutar(() => {
  const argumentos = leerArgumentos(process.argv.slice(2), OPCIONES);
  const { val, num, flag, pideAyuda } = argumentos;
  if (pideAyuda) { console.log(AYUDA); return; }
  if (flag('colores')) { mostrarColores(val('colores'), num('anio')); return; }
  if (flag('listar')) { listar(val('listar')); return; }

  for (const [n, otras] of Object.entries(SOLO_CON)) if (flag(n) && !otras.some(flag)) throw new Error(`--${n} solo sirve con ${otras.map((o) => `--${o}`).join(' o ')}.`);
  if (flag('hoja') && flag('familia')) throw new Error('--hoja y --familia no van juntas: elige una.');
  const lamina = ['hoja', 'familia'].find(flag);
  for (const n of ['nueva', 'estilo', 'avisos']) if (lamina && flag(n)) throw new Error(`--${n} no funciona con --${lamina}.`);

  /** Escribe el SVG en el archivo de `-o`, o lo imprime si no se dio. */
  const escribir = (svg, extra = '') => {
    if (!val('o')) { console.log(svg); return; }
    writeFileSync(val('o'), `${svg}\n`);
    console.error(`Escrito ${val('o')} (${Buffer.byteLength(svg)} bytes${extra})`);
  };
  const opc = opcionesDePersona(argumentos);
  if (lamina === 'hoja') {
    const { semilla, detalle, compacto, ...comun } = opc;
    const h = generarHoja({ semilla, personas: num('cantidad'), columnas: num('columnas'), agrupar: val('agrupar'), detalle, compacto, comun });
    escribir(h.svg, `, ${h.personas.length} siluetas`);
  } else if (lamina === 'familia') {
    const linaje = flag('linaje') ? leerLinaje(val('linaje')) : undefined;
    const f = generarFamilia({ ...opc, generaciones: num('generaciones'), linaje });
    escribir(f.svg, `, ${f.personas.length} personas`);
  } else {
    const persona = opc.ropaNueva ? generarPersonaConRopaNueva(opc) : generarPersona(opc);
    const svg = renderizar(persona, { compacto: opc.compacto });
    if (flag('avisos')) for (const linea of lineasDeAvisos(persona)) console.error(linea);
    escribir(svg);
  }
});
