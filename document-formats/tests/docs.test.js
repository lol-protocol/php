const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const { spawnSync } = require('node:child_process');

globalThis.localStorage = { getItem: () => null, setItem: () => {} };
const library = require('../app/document-formats.js');

const ROOT = path.join(__dirname, '..');
const DOCS = ['README.md', ...fs.readdirSync(path.join(ROOT, 'docs')).filter(f => f.endsWith('.md')).map(f => `docs/${f}`)];

const javascriptBlocks = (file) => {
    const blocks = [];
    const text = fs.readFileSync(path.join(ROOT, file), 'utf8');
    for (const match of text.matchAll(/^```(?:javascript|js)\n([\s\S]*?)^```/gm)) {
        blocks.push({ file, line: text.slice(0, match.index).split('\n').length + 1, code: match[1] });
    }
    return blocks;
};
const blocks = DOCS.flatMap(javascriptBlocks);

// Examples in the docs are not run (they fetch files and touch the page), but they
// must still be real JavaScript that names real methods of the library.

test('the docs have JavaScript examples to check', () => {
    assert.ok(blocks.length >= 30, `only ${blocks.length} JavaScript blocks found`);
});

test('every JavaScript example in README.md and docs/ is valid JavaScript', () => {
    const broken = [];
    for (const { file, line, code } of blocks) {
        try {
            new vm.Script(`(async () => {\n${code}\n})`);
        } catch (error) {
            broken.push(`${file}:${line}: ${error.message}`);
        }
    }
    assert.deepEqual(broken, []);
});

test('the methods the examples call on library classes exist', () => {
    const has = (Class, name) => name in Class || name in Class.prototype;
    const missing = [];
    for (const { file, line, code } of blocks) {
        // const loader = new FormatLoader(...)   ->   loader.load(...) must be a method of FormatLoader.
        const instances = new Map();
        for (const m of code.matchAll(/(?:const|let|var)\s+(\w+)\s*=\s*(?:await\s+)?new\s+(\w+)\(/g)) {
            if (typeof library[m[2]] === 'function') instances.set(m[1], m[2]);
        }
        for (const [name, className] of instances) {
            for (const call of code.matchAll(new RegExp(`\\b${name}\\.(\\w+)\\(`, 'g'))) {
                if (!has(library[className], call[1])) missing.push(`${file}:${line}: ${className} has no ${call[1]}()`);
            }
        }
        // LocalizationManager.lookup(...), ScreenDeviceManager.TYPE_CONFIG... called on the class itself.
        for (const m of code.matchAll(/\b([A-Z]\w+)\.(\w+)\(/g)) {
            if (typeof library[m[1]] === 'function' && !has(library[m[1]], m[2]) && !(m[2] in Function.prototype)) {
                missing.push(`${file}:${line}: ${m[1]} has no ${m[2]}()`);
            }
        }
    }
    assert.deepEqual([...new Set(missing)], []);
});

test('no example declares a class with the name of a library class', () => {
    // A guide that writes its own FormatConverter would teach an interface the library doesn't have.
    const clashes = blocks.flatMap(({ file, line, code }) => [...code.matchAll(/\bclass\s+([A-Z]\w*)/g)]
        .filter(m => typeof library[m[1]] === 'function')
        .map(m => `${file}:${line}: class ${m[1]}`));
    assert.deepEqual(clashes, []);
});

// The examples that read a data file must only name columns that file has: the tutorials once searched
// `common_use` in all_formats_master.csv, which has `description`, and every search threw or warned.
const fenced = (file, languages) => {
    const text = fs.readFileSync(path.join(ROOT, file), 'utf8');
    return [...text.matchAll(new RegExp(`^\`\`\`(?:${languages})\\n([\\s\\S]*?)^\`\`\``, 'gm'))]
        .map(match => ({ file, line: text.slice(0, match.index).split('\n').length + 1, code: match[1] }));
};
const csvHeader = (reference) => {
    const found = [path.join(ROOT, reference), path.join(ROOT, 'docs', reference)].find(candidate => fs.existsSync(candidate));
    return found ? fs.readFileSync(found, 'utf8').split('\n', 1)[0].split(',') : null;
};

test('examples that read a CSV name only columns of that CSV', () => {
    const wrong = [];
    let checked = 0;
    for (const file of DOCS) {
        for (const { line, code } of fenced(file, 'javascript|js|php|python')) {
            const files = [...new Set([...code.matchAll(/(?:\.\.\/)?((?:formats|countries|devices|specs)\/[\w.-]+\.csv)/g)].map(m => m[1]))];
            if (files.length !== 1) continue; // none, or several files in one block: not checked
            const header = csvHeader(files[0]);
            assert.ok(header, `${file}:${line} names ${files[0]}, which does not exist`);
            // snake_case words used as a property, a key or an index (f.common_use, $f['common_use'], row['common_use']), not as a call (pd.read_csv(…))
            const used = new Set([...code.matchAll(/(?:\b\w+\.|\[['"])([a-z]+(?:_[a-z]+)+)\b(?!\s*\()/g)].map(m => m[1]));
            checked += used.size;
            for (const name of used) if (!header.includes(name)) wrong.push(`${file}:${line}: ${name} is not a column of ${files[0]}`);
        }
    }
    assert.ok(checked >= 5, 'the check found few column names: has the pattern stopped matching?');
    assert.deepEqual(wrong, []);
});

test('the PHP endpoint of the tutorial answers every action without a warning', (t) => {
    const probe = spawnSync('php', ['-v'], { encoding: 'utf8' });
    if (probe.error) return t.skip('php is not installed');
    const { code } = fenced('docs/Tutorials.md', 'php')[0];
    const dir = fs.mkdtempSync(path.join(require('node:os').tmpdir(), 'tutorial-php-'));
    fs.mkdirSync(path.join(dir, 'docs'));
    fs.symlinkSync(path.join(ROOT, 'formats'), path.join(dir, 'formats'));
    fs.writeFileSync(path.join(dir, 'docs', 'endpoint.php'), code.replace(/\n\?>\s*$/, '\n'));
    const answer = (query) => spawnSync('php', ['-d', 'display_errors=stderr', '-d', 'error_reporting=E_ALL', '-r',
        'parse_str($argv[1], $_GET); include "endpoint.php";', query], { cwd: path.join(dir, 'docs'), encoding: 'utf8' });
    const cases = [['action=search&q=letter', (r) => Object.keys(r).includes('Letter')],
        ['action=search&q=a4', (r) => Object.keys(r).includes('A4')],
        ['action=country&country=USA', (r) => Object.keys(r).includes('Letter')],
        ['action=format&name=A4', (r) => r.format_name === 'A4'],
        ['action=search', (r) => typeof r === 'object'],
        ['', (r) => Object.keys(r).length > 10]];
    for (const [query, ok] of cases) {
        const { stdout, stderr } = answer(query);
        assert.equal(stderr, '', `"${query}" printed: ${stderr}`);
        assert.ok(ok(JSON.parse(stdout)), `"${query}" answered something unexpected`);
    }
    fs.rmSync(dir, { recursive: true });
});
