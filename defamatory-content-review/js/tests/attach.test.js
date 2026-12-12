const test = require('node:test');
const assert = require('node:assert/strict');
const { attach, attachAll } = require('../limit-repeated-letters.js');
const { FakeInput } = require('./support/fake-input.js');

// attach()/attachAll(): recortar lo que se escribe en un campo sin perder el cursor.

test('attach recorta al escribir y deja el cursor donde estaba', () => {
    const input = new FakeInput();
    const removed = [];
    attach(input, { onLimit: (detail) => removed.push(detail.removed) });

    input.type('puuu');
    assert.deepEqual([input.value, input.selectionStart], ['puu', 3]);
    input.type('puuuta', 4); // el cursor estaba tras la 3.ª «u»
    assert.deepEqual([input.value, input.selectionStart, input.selectionEnd], ['puuta', 3, 3]);
    input.type('hola');
    assert.deepEqual(removed, [1, 1], 'sólo avisa cuando recorta');
});

test('attach recorta un texto pegado y avisa con un evento', () => {
    const input = new FakeInput();
    attach(input);

    input.type('aaaaaa bbbbbb');
    assert.equal(input.value, 'aa bb');
    assert.equal(input.dispatched.length, 1);
    assert.deepEqual([input.dispatched[0].type, input.dispatched[0].detail.removed, input.dispatched[0].detail.max], ['repeated-letters-limited', 8, 2]);
});

test('attach limpia el valor que el campo ya traía', () => {
    const input = new FakeInput('puuuuta');
    attach(input);
    assert.equal(input.value, 'puuta');
});

test('attach respeta la composición de un IME y limpia al terminarla', () => {
    const input = new FakeInput();
    attach(input);

    input.fire('compositionstart');
    input.value = 'aaaa';
    input.fire('input', { isComposing: true });
    assert.equal(input.value, 'aaaa');
    input.fire('compositionend');
    assert.equal(input.value, 'aa');
});

test('attach devuelve la función que lo desengancha', () => {
    const input = new FakeInput();
    const detach = attach(input);
    detach();
    input.type('aaaa');
    assert.equal(input.value, 'aaaa');
});

test('attach tolera campos sin cursor ni setSelectionRange', () => {
    const input = new FakeInput();
    input.selectionStart = input.selectionEnd = null;
    input.setSelectionRange = () => { throw new Error('InvalidStateError'); };
    attach(input);
    input.type('aaaa', null);
    assert.equal(input.value, 'aa');
});

test('attachAll engancha los campos marcados y lee el tope de data-max-repeat', () => {
    const [two, one] = [new FakeInput(), new FakeInput()];
    two.dataset.maxRepeat = '';
    one.dataset.maxRepeat = '1';
    const container = { querySelectorAll: (selector) => (selector === '[data-max-repeat]' ? [two, one] : []) };

    const detachers = attachAll(container);
    two.type('aaaa');
    one.type('aaaa');

    assert.equal(detachers.length, 2);
    assert.deepEqual([two.value, one.value], ['aa', 'a']);
});
