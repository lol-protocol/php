// Cada animación se nombra en tres lugares que tienen que hablar de lo mismo: la tarjeta de la galería (data/catalog.js,
// la que abre la página), la propia página (su <title>, su encabezado y su descripción) y la tabla del README. Una tarjeta que
// describe otra animación que la que abre es un error que ninguna otra prueba ve: las páginas cargan bien y los botones andan.
//
// No hace falta navegador: el encabezado de cada página es HTML estático. `npm test` lo corre antes de abrir las páginas.
import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import vm from 'node:vm';
import { ANIMACIONES, Informe, RAIZ, paginasDeAnimacion } from './support.mjs';

const informe = new Informe();

// ---- data/catalog.js: es un script con `const animationsData = {...}`, no un módulo; se evalúa aparte.
const datos = vm.runInNewContext(`${readFileSync(join(RAIZ, 'data', 'catalog.js'), 'utf8')}\nanimationsData;`);
const entradas = Object.values(datos).flatMap(grupo => grupo.animations);

// ---- las palabras que importan de un texto (sin tildes, mayúsculas ni palabras de relleno)
const RELLENO = new Set(['los', 'las', 'del', 'con', 'una', 'uno', 'por', 'que', 'sus', 'como', 'para', 'desde', 'entre', 'sobre', 'cada', 'sin', 'mas']);
const palabras = (texto) => new Set(
    texto.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().match(/[a-z0-9]+/g)
        ?.filter(p => p.length >= 3 && !RELLENO.has(p)) ?? []
);
const enComun = (a, b) => [...palabras(a)].filter(p => palabras(b).has(p));

// ---- las páginas
const paginas = paginasDeAnimacion().map(f => f.replace(/^animacion-|\.html$/g, ''));
const idsDeDatos = entradas.map(a => a.id);
const repetidos = idsDeDatos.filter((id, i) => idsDeDatos.indexOf(id) !== i);
if (repetidos.length) informe.falla(`catalog.js: ids repetidos: ${repetidos.join(', ')}`);
for (const id of paginas.filter(id => !idsDeDatos.includes(id))) informe.falla(`animacion-${id}.html no tiene tarjeta en catalog.js`);
for (const id of idsDeDatos.filter(id => !paginas.includes(id))) informe.falla(`catalog.js tiene la tarjeta «${id}» pero no existe animacion-${id}.html`);

const MINIMO_DESCRIPCION = 2; // palabras en común entre la descripción de la tarjeta y la de la página
for (const a of entradas.filter(a => paginas.includes(a.id))) {
    const html = readFileSync(join(ANIMACIONES, `animacion-${a.id}.html`), 'utf8');
    const titulo = html.match(/<title>(.*?)<\/title>/s)?.[1].trim() ?? '';
    const panel = html.match(/<div class="info-panel">\s*<h2>(.*?)<\/h2>\s*<p>(.*?)<\/p>/s);
    if (!panel) { informe.falla(`animacion-${a.id}.html: no tiene el panel de información (h2 + p)`); continue; }
    const [, encabezado, descripcion] = panel;
    const ID = a.id.toUpperCase();
    informe.igual(`animacion-${a.id}.html: encabezado`, encabezado, `${ID}) ${a.title}`);
    informe.igual(`animacion-${a.id}.html: <title>`, titulo, `Animación ${ID} - ${a.title}`);
    if (enComun(a.description, descripcion).length < MINIMO_DESCRIPCION) {
        informe.falla(`«${a.id}»: la descripción de la tarjeta («${a.description}») no habla de lo que dice la página («${descripcion}»)`);
    }
}

// ---- la tabla del README: grupo, id, título y categoría de cada animación
const readme = readFileSync(join(RAIZ, 'README.md'), 'utf8');
const tabla = readme.split(/^## Animaciones$/m)[1]?.split(/^## /m)[0] ?? '';
const filasDeTabla = tabla.split('\n').filter(l => l.startsWith('|')).slice(2); // sin el encabezado ni la línea |---|
const filas = filasDeTabla.map(l => l.match(/^\|[^|]*\|\s*([A-Z]{1,2})\s*\|\s*(.+?)\s*\|\s*(.+?)\s*\|$/))
    .filter(Boolean).map(m => ({ id: m[1].toLowerCase(), titulo: m[2], categoria: m[3] }));
if (filas.length !== filasDeTabla.length) informe.falla(`README: ${filasDeTabla.length - filas.length} fila(s) de la tabla de animaciones no tienen el formato | grupo | ID | título | categoría |`);
if (filas.length !== entradas.length) informe.falla(`README: la tabla de animaciones tiene ${filas.length} filas y catalog.js ${entradas.length} animaciones`);
for (const f of filas) {
    const a = entradas.find(e => e.id === f.id);
    if (!a) { informe.falla(`README: la fila «${f.id.toUpperCase()}» no existe en catalog.js`); continue; }
    if (a.title !== f.titulo || a.category !== f.categoria) {
        informe.falla(`README: «${f.id.toUpperCase()}» dice «${f.titulo}» (${f.categoria}) y catalog.js «${a.title}» (${a.category})`);
    }
}

// ---- la dificultad: el modal de detalles le busca color en DIFFICULTY_COLORS, y sin él la insignia queda sin fondo
const fuenteModal = readFileSync(join(ANIMACIONES, 'gallery-modal-template.js'), 'utf8');
const conColor = [...(fuenteModal.match(/DIFFICULTY_COLORS\s*[=:]\s*\{([^}]*)\}/)?.[1] ?? '').matchAll(/'([^']+)'\s*:/g)].map(m => m[1]);
if (conColor.length === 0) informe.falla('gallery-modal-template.js: no se encontró DIFFICULTY_COLORS');
for (const a of entradas.filter(a => !conColor.includes(a.difficulty))) {
    informe.falla(`«${a.id}»: su dificultad «${a.difficulty}» no tiene color en DIFFICULTY_COLORS (${conColor.join(', ')})`);
}

informe.terminar('nombres y datos', `${entradas.length} tarjetas, ${paginas.length} páginas y ${filas.length} filas del README coinciden`);
