#!/usr/bin/env node
// CLI: genera una silueta y la escribe en un archivo SVG o la imprime.
//   node bin/generar.js --semilla 7 --atuendo huaso -o huaso.svg
//   node bin/generar.js --region andes --anio 1500 --sexo f --edad 30
//   node bin/generar.js --nueva --estilo festivo --semilla 12 > nueva.svg
//   node bin/generar.js --listar atuendos|regiones|prendas|tintes

import { readFileSync, writeFileSync } from 'node:fs';
import { generarFamilia, generarHoja, renderizar, generarPersona, generarPersonaConRopaNueva, PEINADOS, BARBAS, TOCADOS, ATUENDOS, PRENDAS, TINTES, REGIONES, ETNIAS, listarCatalogo, distribucionColor, catalogoColores } from '../src/index.js';

const args = process.argv.slice(2);
const val = (n) => { const i = args.findIndex((a) => a === `--${n}` || (n === 'o' && a === '-o')); return i >= 0 ? args[i + 1] : undefined; };
const flag = (n) => args.includes(`--${n}`);

// Una opción mal escrita o sin su valor es un error (antes se ignoraba en silencio y salía otra persona).
const BOOLEANAS = ['ayuda', 'help', 'avisos', 'compacto', 'familia', 'hoja', 'nueva', 'rasgos'];
const CON_VALOR = ['altura', 'cantidad', 'columnas', 'anio', 'atuendo', 'barba', 'brazo-libre', 'cabello', 'clase', 'colores', 'colores-modo', 'contorno', 'corpulencia', 'detalle', 'edad', 'esquema', 'estilo', 'etnia', 'fondo', 'generaciones', 'linaje', 'listar', 'manos', 'peinado', 'piel', 'pose', 'postura', 'region', 'saludo', 'saludo-estilo', 'semilla', 'sexo', 'tocado', 'vestir', 'vista'];
function distancia(a, b) {
  const d = Array.from({ length: a.length + 1 }, (_, i) => [i, ...Array(b.length).fill(0)]);
  for (let j = 1; j <= b.length; j++) d[0][j] = j;
  for (let i = 1; i <= a.length; i++) for (let j = 1; j <= b.length; j++) d[i][j] = Math.min(d[i - 1][j] + 1, d[i][j - 1] + 1, d[i - 1][j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
  return d[a.length][b.length];
}
function revisarArgumentos() {
  const conocidas = [...BOOLEANAS, ...CON_VALOR];
  for (let i = 0; i < args.length; i++) {
    const a = args[i];
    if (a === '-o') { if (args[i + 1] === undefined || args[i + 1].startsWith('--')) throw new Error('Falta el valor de -o (el archivo de salida).'); i++; continue; }
    if (!a.startsWith('--')) throw new Error(`Argumento inesperado: ${JSON.stringify(a)}. Las opciones empiezan con -- (usa --ayuda).`);
    const nombre = a.slice(2);
    if (!conocidas.includes(nombre)) {
      const cerca = conocidas.map((c) => [c, distancia(nombre, c)]).sort((x, y) => x[1] - y[1])[0];
      throw new Error(`Opción desconocida: ${a}${cerca && cerca[1] <= 2 ? ` (¿quisiste decir --${cerca[0]}?)` : ''}. Usa --ayuda para ver las opciones.`);
    }
    if (CON_VALOR.includes(nombre)) {
      const v = args[i + 1];
      if (v === undefined || v.startsWith('--') || v === '-o') throw new Error(`Falta el valor de ${a}.`);
      i++;
    }
  }
}
try { revisarArgumentos(); } catch (e) { console.error(`Error: ${e.message}`); process.exit(2); }

if (flag('ayuda') || flag('help')) {
  console.log(`Uso: node bin/generar.js [opciones]
  --semilla N        misma semilla, misma persona (por defecto 1)
  --atuendo ID       atuendo del catálogo (--listar atuendos)
  --region ID --anio N --clase baja|media|alta
  --etnia ID[,ID2]   pueblo o cultura; con ella se estiman región, piel, cabello, peinado, barba y estatura (--listar etnias)
  --saludo derecha|izquierda|ambas|ninguno   mano en saludo (por defecto derecha: la de la persona, a la izquierda de quien mira)
  --avisos           imprime en la salida de error lo que se estimó y los filtros que hubo que aflojar
  --sexo f|m  --edad N  --corpulencia delgada|media|robusta|corpulenta  --altura CM
  --pose casual|firme|infantil|mayor|segun-edad   casual (por defecto): cabeza inclinada, peso en una pierna, brazo libre en la cintura o el bolsillo… distinto con cada semilla; firme: simétrica; infantil, mayor o segun-edad: poses propias de cada edad; con --saludo ninguno se puede usar pose.manos (juntas o cruzados) y pose.brazoLibre pecho desde la biblioteca
  --manos juntas|plegaria|cruzados|jarras|espalda   ambas manos al frente, en plegaria, brazos cruzados, manos en las caderas o a la espalda (con --saludo ninguno)
  --brazo-libre abajo|cintura|bolsillo|pecho|espalda   --saludo-estilo alto|medio|bajo|inclinado   cómo levanta la mano el saludo
  --contorno suave   por defecto no hay bordes; 'suave' añade un borde fino y tenue
  --postura firme|relajada|abierta  --piel ID|#hex  --cabello ID|#hex
  --vista frente|espalda   de espalda la figura sale reflejada, sin rostro ni barba y sin lo que solo se ve por delante (botones, collares, delantales…)
  --familia          árbol de ascendencia en un SVG: --generaciones 1 a 4, --linaje archivo.json ({ etnia, padre: {...}, madre: {...} }), y --etnia --anio --edad --sexo --semilla de la persona
  --hoja             hoja de contacto: varias siluetas en un SVG, cada una con su semilla (--semilla:1, --semilla:2…): --cantidad 1 a 60 (12 por defecto), --columnas 1 a 12, y --region --anio --sexo --etnia… para todas
  --compacto         SVG unos 7 % más liviano (coordenadas con 1 decimal)
  --detalle minimo|medio|alto  --rasgos  --fondo '#efe9dd'
  --vestir ID,ID,…   viste prenda por prenda (--listar prendas); los colores salen del catálogo de cada una
  --peinado ID --barba ID --tocado ID   cabeza a mano (--listar peinados|barbas|tocados)
  --nueva [--estilo sobrio|trabajo|festivo|ceremonial] [--esquema analogo|complementario|triada|monocromo|tierra|festivo]
  --colores ID       catálogo de colores de una prenda, con el % de cada color (usa --anio para quitar tintes que aún no existían)
  --colores-modo atuendo   los colores salen de la paleta del atuendo en vez de los perfiles de cada prenda
  --listar atuendos|regiones|etnias|prendas|tintes|colores|peinados|barbas|tocados|resumen|auditoria|fuentes   (auditoria: lo que conviene revisar con fuentes del propio pueblo; fuentes: la referencia de cada etnia y atuendo, o «(sin fuente)»)
  -o archivo.svg`);
  process.exit(0);
}
const prendaColores = val('colores');
if (prendaColores) {
  const anioC = val('anio') === undefined ? undefined : Number(val('anio'));
  const pr = PRENDAS.find((p) => p.id === prendaColores);
  if (!pr) { console.error(`Prenda desconocida: ${prendaColores}. Usa --listar prendas.`); process.exit(2); }
  console.log(`${pr.nombre} (${pr.id})${anioC === undefined ? '' : ` en el año ${anioC}`}`);
  for (const [rol, lista] of Object.entries(catalogoColores(prendaColores, { anio: anioC }))) {
    console.log(`\n  ${rol}:`);
    for (const x of lista) console.log(`    ${String(x.pct.toFixed(1)).padStart(5)} %  ${x.hex}  ${x.nombre}  [${x.origen}]`);
  }
  process.exit(0);
}

/** `--listar`: imprime una de las listas del catálogo. */
function listarEnPantalla(cual) {
  const f = { atuendos: () => ATUENDOS.map((a) => `${a.id}\t${a.sexo}\t${a.region}\t${a.epoca.join('..')}\t${a.confianza}\t${a.nombre}`),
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
    resumen: () => Object.entries(listarCatalogo()).map(([k, v]) => `${k}\t${v}`) }[cual];
  if (!f) throw new Error('Nada que listar con ese nombre.');
  console.log(f().join('\n'));
}

const num = (n) => (val(n) === undefined ? undefined : Number(val(n)));
const opc = {
  semilla: val('semilla') === undefined ? 1 : (Number.isNaN(Number(val('semilla'))) ? val('semilla') : Number(val('semilla'))),
  atuendo: val('atuendo'), region: val('region'), anio: num('anio'), clase: val('clase'), sexo: val('sexo'), edad: num('edad'),
  corpulencia: val('corpulencia') !== undefined && val('corpulencia') !== '' && !Number.isNaN(Number(val('corpulencia'))) ? Number(val('corpulencia')) : val('corpulencia'), altura: num('altura'), postura: val('postura'), piel: val('piel'), cabello: val('cabello'),
  detalle: val('detalle'), rasgos: flag('rasgos'), fondo: val('fondo'), pose: (val('manos') || val('brazo-libre') || val('saludo-estilo')) ? { ...(val('manos') ? { manos: val('manos') } : {}), ...(val('brazo-libre') ? { brazoLibre: val('brazo-libre') } : {}), ...(val('saludo-estilo') ? { saludoEstilo: val('saludo-estilo') } : {}) } : (val('pose') === 'casual' ? undefined : val('pose')), contorno: val('contorno'),
  compacto: flag('compacto') || undefined, vista: val('vista'), ropaNueva: flag('nueva'), estilo: val('estilo'), esquema: val('esquema'), colores: val('colores-modo'),
  etnia: val('etnia'), saludo: val('saludo'), vestir: val('vestir') ? val('vestir').split(',').map((x) => x.trim()).filter(Boolean) : undefined, peinado: val('peinado'), barba: val('barba'), tocado: val('tocado'),
};
for (const k of Object.keys(opc)) if (opc[k] === undefined) delete opc[k];

/** Escribe el SVG en el archivo de `-o`, o lo imprime si no se dio. */
function escribir(contenido, extra = '') {
  const salida = val('o');
  if (!salida) { console.log(contenido); return; }
  writeFileSync(salida, `${contenido}\n`);
  console.error(`Escrito ${salida} (${contenido.length} bytes${extra})`);
}

function dibujarHojaDeContacto() {
  const { semilla, detalle, compacto, ...comun } = opc;
  const h = generarHoja({ semilla, personas: num('cantidad'), columnas: num('columnas'), detalle, compacto, comun });
  escribir(h.svg, `, ${h.personas.length} siluetas`);
}

function dibujarFamilia() {
  const linaje = val('linaje') ? JSON.parse(readFileSync(val('linaje'), 'utf8')) : undefined;
  const { semilla, anio, edad, sexo, etnia, saludo, detalle, compacto } = opc;
  const f = generarFamilia({ semilla, generaciones: num('generaciones'), anio, edad, sexo, etnia, linaje, saludo, detalle, compacto });
  escribir(f.svg, `, ${f.personas.length} personas`);
}

function dibujarPersona() {
  const p = opc.ropaNueva ? generarPersonaConRopaNueva(opc) : generarPersona(opc);
  const svg = renderizar(p, { detalle: opc.detalle, fondo: opc.fondo, contorno: opc.contorno, compacto: opc.compacto });
  if (flag('avisos')) for (const linea of lineasDeAvisos(p)) console.error(linea);
  escribir(svg);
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

// Sin process.exit(0): cortaría la salida por una tubería, que Node vacía después de console.log.
try {
  const varias = ['hoja', 'familia'].filter(flag);
  if (varias.length > 1) throw new Error('--hoja y --familia no van juntas: elige una.');
  if (varias.length && opc.ropaNueva) throw new Error(`--nueva no funciona con --${varias[0]}.`);
  if (val('listar')) listarEnPantalla(val('listar'));
  else if (flag('hoja')) dibujarHojaDeContacto();
  else if (flag('familia')) dibujarFamilia();
  else dibujarPersona();
} catch (e) { console.error(`Error: ${e.message}`); process.exit(2); }
