// SequenceToggle: un callback que se repite cada tanto, y que en pausa recuerda cuánto faltaba.

class SequenceToggle extends AnimationToggle {
    constructor(callback, delay = 4000) {
        super();
        this.callback = callback;
        this.delay = delay;
        this.timeoutId = null;
        this.startedAt = 0;
        this.remaining = null; // lo que faltaba para el siguiente ciclo al pausar
    }

    // toggle() es el de AnimationToggle: llama a pause() o a resume() de esta clase, que ya detienen o
    // reanudan la secuencia. Antes también la reanudaba aquí, y el callback corría dos veces.
    pause() {
        super.pause();
        if (this.timeoutId) this.remaining = Math.max(0, this.delay - (performance.now() - this.startedAt));
        this._clearTimeout();
    }

    // Continúa el ciclo donde quedó (antes lo empezaba de nuevo). Sin ciclo a medias, arranca uno.
    resume() {
        super.resume();
        if (this.remaining === null) this.scheduleNext();
        else this._schedule(this.remaining);
    }

    _schedule(ms) {
        this.remaining = null;
        this.startedAt = performance.now() - (this.delay - ms);
        this.timeoutId = setTimeout(() => this.scheduleNext(), ms);
    }

    _clearTimeout() {
        if (this.timeoutId) {
            clearTimeout(this.timeoutId);
            this.timeoutId = null;
        }
    }

    scheduleNext() {
        this._clearTimeout();
        this.remaining = null;
        this.callback();
        if (this.isAnimating) this._schedule(this.delay);
    }
}
