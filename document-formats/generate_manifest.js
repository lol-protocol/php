#!/usr/bin/env node
/**
 * Keeps manifiesto.tsv, the list of every file of the module: what it does, its language and the
 * version it needs, how many lines it has, its quality, whether it has comments or hard-coded data…
 *
 *   node generate_manifest.js          updates the measured columns, adds new files and drops the ones that are gone
 *   node generate_manifest.js --check  writes nothing: exits 1 if a file has no row, a row has no file, a measure is
 *                                      stale or a cell still says PENDIENTE (the tests run this)
 *
 * Two kinds of columns:
 *   - MEASURED (this script computes them; don't edit): lenguaje, loc, loc_codigo, lineas_comentario, tiene_comentarios.
 *   - WRITTEN BY HAND (the maintainer's judgement; the script keeps them): emoji, tipo, que_hace, version_compatible,
 *     datos_en_duro, generado, cubierto_por, calidad, nota_calidad.
 * A new file enters with PENDIENTE in the hand-written columns, and --check fails while any is left.
 *
 * The column names are the ones `efemerides/manifiesto.tsv` uses, so the manifests of the modules read alike;
 * the cells are in English, like the rest of this module.
 *
 * `loc` is the number of lines of the file; `lineas_comentario`, the ones that are only a comment (a comment at the
 * end of a line of code doesn't count); `loc_codigo`, the ones that are neither blank nor only a comment.
 * JSON, Markdown, CSV, TSV and plain text have no comments: tiene_comentarios is "n/a".
 */
'use strict';

const fs = require('node:fs');
const path = require('node:path');

const ROOT = __dirname;
const OUTPUT = path.join(ROOT, 'manifiesto.tsv');
/** Files of the module that live outside its folder (its CI workflow), relative to the module. */
const EXTRAS = ['../.github/workflows/pruebas-document-formats.yml'];
const SKIP = new Set(['node_modules', '.git', '__pycache__', 'manifiesto.tsv']);

const COLUMNS = ['archivo', 'emoji', 'tipo', 'que_hace', 'lenguaje', 'version_compatible', 'loc', 'loc_codigo',
    'lineas_comentario', 'tiene_comentarios', 'datos_en_duro', 'generado', 'cubierto_por', 'calidad', 'nota_calidad'];
const MEASURED = ['lenguaje', 'loc', 'loc_codigo', 'lineas_comentario', 'tiene_comentarios'];
const BY_HAND = COLUMNS.filter(c => c !== 'archivo' && !MEASURED.includes(c));

/** extension -> [language name, comment family or null when the format has no comments] */
const LANGUAGES = {
    '.js': ['JavaScript', 'c'], '.php': ['PHP', 'php'], '.py': ['Python', 'py'], '.html': ['HTML', 'html'],
    '.css': ['CSS', 'c'], '.sql': ['SQL', 'sql'], '.yml': ['YAML', 'hash'],
    '.json': ['JSON', null], '.md': ['Markdown', null], '.csv': ['CSV', null], '.tsv': ['TSV', null],
};
const languageOf = (file) => LANGUAGES[path.extname(file)] ?? ['text', null];

/** Counts the lines of a file, and which are only a comment, according to its comment family. */
const measure = (text, family) => {
    const lines = text.split('\n');
    if (lines.length && lines[lines.length - 1] === '') lines.pop();
    let comment = 0;
    let code = 0;
    let inBlock = false;       // /* ... */ in js, php, css, sql and html
    let inHtml = false;        // <!-- ... -->
    let inDocstring = false;   // """ ... """ in python
    for (const line of lines) {
        const t = line.trim();
        if (t === '') continue;
        let isComment = false;
        if (family === 'py') {
            if (inDocstring) {
                isComment = true;
                if (t.includes('"""')) inDocstring = false;
            } else if (t.startsWith('"""')) {
                isComment = true;
                if (!t.slice(3).includes('"""')) inDocstring = true;
            } else if (t.startsWith('#')) {
                isComment = true;
            }
        } else if (family === 'hash') {
            isComment = t.startsWith('#');
        } else if (family !== null) {
            if (inBlock) {
                isComment = true;
                if (t.includes('*/')) inBlock = false;
            } else if (inHtml) {
                isComment = true;
                if (t.includes('-->')) inHtml = false;
            } else if (t.startsWith('/*')) {
                isComment = true;
                if (!t.includes('*/', 2)) inBlock = true;
            } else if (t.startsWith('//') && family !== 'sql' && family !== 'html') {
                isComment = true;
            } else if (t.startsWith('--') && family === 'sql') {
                isComment = true;
            } else if (t.startsWith('#') && family === 'php') {
                isComment = true;
            } else if (t.startsWith('<!--') && family === 'html') {
                isComment = true;
                if (!t.includes('-->')) inHtml = true;
            }
        }
        if (isComment) comment++; else code++;
    }
    return { loc: lines.length, loc_codigo: code, lineas_comentario: comment };
};

const listFiles = () => {
    const out = [];
    const walk = (dir) => {
        for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
            if (SKIP.has(entry.name)) continue;
            const full = path.join(dir, entry.name);
            if (entry.isDirectory()) walk(full);
            else out.push(path.relative(ROOT, full).split(path.sep).join('/'));
        }
    };
    walk(ROOT);
    return [...out, ...EXTRAS].sort();
};

const measuresOf = (file) => {
    const [language, family] = languageOf(file);
    const m = measure(fs.readFileSync(path.join(ROOT, file), 'utf8'), family);
    return {
        lenguaje: language,
        loc: String(m.loc),
        loc_codigo: String(m.loc_codigo),
        lineas_comentario: String(m.lineas_comentario),
        tiene_comentarios: family === null ? 'n/a' : (m.lineas_comentario > 0 ? 'sí' : 'no'),
    };
};

const readManifest = () => {
    if (!fs.existsSync(OUTPUT)) return {};
    const rows = fs.readFileSync(OUTPUT, 'utf8').split('\n').filter(l => l !== '');
    const header = rows.shift().split('\t');
    if (header.join('\t') !== COLUMNS.join('\t')) {
        throw new Error(`manifiesto.tsv has other columns than generate_manifest.js expects:\n  ${header.join(' | ')}`);
    }
    const out = {};
    rows.forEach((row, i) => {
        const cells = row.split('\t');
        if (cells.length !== COLUMNS.length) throw new Error(`manifiesto.tsv, row ${i + 2}: ${cells.length} columns instead of ${COLUMNS.length}`);
        out[cells[0]] = Object.fromEntries(COLUMNS.map((c, j) => [c, cells[j]]));
    });
    return out;
};

const args = process.argv.slice(2);
const check = args.includes('--check');
const unknown = args.filter(a => a !== '--check');
if (unknown.length) {
    console.error(`Unknown argument: ${unknown.join(' ')}\nUsage: node generate_manifest.js [--check]`);
    process.exit(2);
}

const existing = readManifest();
const files = listFiles();
const problems = [];
const rows = files.map((file) => {
    const old = existing[file];
    const row = { archivo: file };
    for (const c of BY_HAND) row[c] = old ? old[c] : 'PENDIENTE';
    const m = measuresOf(file);
    for (const c of MEASURED) {
        if (old && old[c] !== m[c]) problems.push(`${file}: ${c} says "${old[c]}" and measures "${m[c]}"`);
        row[c] = m[c];
    }
    if (!old) problems.push(`${file}: not in manifiesto.tsv`);
    for (const c of BY_HAND) {
        if (row[c] === 'PENDIENTE' || row[c].trim() === '') problems.push(`${file}: ${c} is still to be written`);
        if (/[\t\n\r]/.test(row[c])) throw new Error(`${file}: column ${c} can't hold tabs or line breaks`);
    }
    return row;
});
for (const file of Object.keys(existing)) {
    if (!files.includes(file)) problems.push(`${file}: is in manifiesto.tsv but the file doesn't exist`);
}

const text = COLUMNS.join('\t') + '\n' + rows.map(r => COLUMNS.map(c => r[c]).join('\t')).join('\n') + '\n';

if (check) {
    const onDisk = fs.existsSync(OUTPUT) ? fs.readFileSync(OUTPUT, 'utf8') : null;
    if (onDisk !== null && onDisk !== text && problems.length === 0) problems.push("manifiesto.tsv isn't in the order or format the script writes");
    if (problems.length) {
        console.error(`manifiesto.tsv is out of date:\n  ${problems.join('\n  ')}\nRun "node generate_manifest.js", fill in whatever says PENDIENTE and commit what changes.`);
        process.exit(1);
    }
    console.log(`manifiesto.tsv is up to date (${rows.length} files).`);
} else {
    fs.writeFileSync(OUTPUT, text);
    const pending = problems.filter(p => p.includes('still to be written')).length;
    console.log(`Wrote manifiesto.tsv: ${rows.length} files${pending ? `, ${pending} cells PENDIENTE to fill in by hand.` : '.'}`);
}
