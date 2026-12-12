/** El mínimo de un campo de texto que usa attach(): valor, cursor y eventos. */
class FakeInput {
    constructor(value = '') {
        this.value = value;
        this.selectionStart = this.selectionEnd = value.length;
        this.dataset = {};
        this.listeners = {};
        this.dispatched = [];
    }
    addEventListener(type, fn) { (this.listeners[type] ||= []).push(fn); }
    removeEventListener(type, fn) { this.listeners[type] = (this.listeners[type] || []).filter((f) => f !== fn); }
    setSelectionRange(start, end) { this.selectionStart = start; this.selectionEnd = end; }
    dispatchEvent(event) { this.dispatched.push(event); return true; }
    fire(type, props = {}) { (this.listeners[type] || []).slice().forEach((fn) => fn({ type, ...props })); }
    type(value, caret = value.length) { this.value = value; this.selectionStart = this.selectionEnd = caret; this.fire('input'); }
}

module.exports = { FakeInput };
