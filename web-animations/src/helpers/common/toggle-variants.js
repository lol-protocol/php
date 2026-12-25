// Variantes de AnimationToggle: secuencias repetidas, emisores de partículas y ciclos de AnimationManager.

// Sequence-based toggle for repeated callbacks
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

// Particle emitter for spawning/destroying elements on interval
class ParticleEmitterToggle extends AnimationToggle {
    constructor(emitFn, emitInterval) {
        super();
        this.emitFn = emitFn;
        this.emitInterval = emitInterval;
        this.emitterIntervalId = null;
    }

    // toggle() es el de AnimationToggle: pause() y resume() de esta clase ya detienen o arrancan el emisor.
    pause() {
        super.pause();
        this._stopEmitting();
    }

    resume() {
        super.resume();
        this.startEmitting();
    }

    _stopEmitting() {
        if (this.emitterIntervalId) {
            clearInterval(this.emitterIntervalId);
            this.emitterIntervalId = null;
        }
    }

    startEmitting() {
        this._stopEmitting();
        if (!this.isAnimating) return;
        this.emitterIntervalId = setInterval(() => {
            if (this.isAnimating) this.emitFn();
        }, this.emitInterval);
    }
}

// Toggle for pages driven by an AnimationManager (physics objects)
class ManagerToggle extends AnimationToggle {
    constructor(manager) {
        super();
        this.manager = manager;
        if (!this.isAnimating) {
            manager.pause();
            manager.objects.forEach(obj => obj.render?.());  // quietos, pero cada uno en su sitio
        }
    }

    pause() {
        super.pause();
        this.manager.pause();
    }

    resume() {
        super.resume();
        this.manager.resume();
    }
}
