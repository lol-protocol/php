const test = require('node:test');
const assert = require('node:assert/strict');
const {
    DEFAULT_MAX, limitRepeatedLetters, hasTooManyRepeatedLetters, limitWithMap,
} = require('../limit-repeated-letters.js');

// El recorte en sí, sin campo de texto: el enganche a <input> está en attach.test.js.

test('el tope por defecto es 2', () => assert.equal(DEFAULT_MAX, 2));

test('recorta a 2 las rachas de 3 o más letras iguales', () => {
    assert.equal(limitRepeatedLetters('puuuuta'), 'puuta');
    assert.equal(limitRepeatedLetters('aaa'), 'aa');
    assert.equal(limitRepeatedLetters('hooolaaa mmmundo'), 'hoolaa mmundo');
});

test('deja pasar las palabras con letra doble legítima', () => {
    for (const word of ['perro', 'calle', 'llamar', 'coordinar', 'Hannah', 'class', 'looser', 'aa', 'ñoño']) {
        assert.equal(limitRepeatedLetters(word), word);
    }
});

test('«la misma letra» no distingue mayúsculas ni tildes', () => {
    assert.equal(limitRepeatedLetters('PUUUTA'), 'PUUTA');
    assert.equal(limitRepeatedLetters('aAa'), 'aA');
    assert.equal(limitRepeatedLetters('uúu'), 'uú');
    assert.equal(limitRepeatedLetters('sí, sííí'), 'sí, síí');
});

test('espacios, signos y dígitos cortan la racha; los dígitos no cuentan como letras', () => {
    assert.equal(limitRepeatedLetters('a a a'), 'a a a');
    assert.equal(limitRepeatedLetters('a.a.a'), 'a.a.a');
    assert.equal(limitRepeatedLetters('1000 y 111'), '1000 y 111');
    assert.equal(limitRepeatedLetters('😀😀😀'), '😀😀😀');
});

test('las marcas combinables y los caracteres invisibles no esquivan el tope', () => {
    assert.equal(limitRepeatedLetters('úúú'), 'úú');
    assert.equal(limitRepeatedLetters('pu​uuta'), 'pu​uta');
});

test('funciona con letras fuera del plano básico', () => {
    assert.equal(limitRepeatedLetters('𝒜𝒜𝒜'), '𝒜𝒜');
});

test('el tope se puede cambiar y un valor inválido vuelve al de 2', () => {
    assert.equal(limitRepeatedLetters('aaaa', { max: 1 }), 'a');
    assert.equal(limitRepeatedLetters('aaaa', { max: 3 }), 'aaa');
    for (const max of [0, -1, NaN, 'x', 1.5]) assert.equal(limitRepeatedLetters('aaaa', { max }), 'aa');
});

test('keep protege lo que debe poder llevar 3 iguales', () => {
    const keep = [/\b[IVXLCDM]{3,}\b/, /\bwww\b/i];
    assert.equal(limitRepeatedLetters('Carlos III y www.sitio.com', { keep }), 'Carlos III y www.sitio.com');
    assert.equal(limitRepeatedLetters('Carlos III y www.sitio.com'), 'Carlos II y ww.sitio.com');
    assert.equal(limitRepeatedLetters('wwww', { keep }), 'ww');
});

test('hasTooManyRepeatedLetters', () => {
    assert.equal(hasTooManyRepeatedLetters('puuuta'), true);
    assert.equal(hasTooManyRepeatedLetters('puuta'), false);
    assert.equal(hasTooManyRepeatedLetters(''), false);
});

test('limitWithMap dice cuánto queda antes de cada posición', () => {
    const { text, map } = limitWithMap('puuuta');
    assert.equal(text, 'puuta');
    assert.deepEqual(map, [0, 1, 2, 3, 3, 4, 5]);
});
