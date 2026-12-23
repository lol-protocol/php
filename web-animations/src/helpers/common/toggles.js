// Alternadores de pausa/reanudación: AnimationToggle y sus tres variantes (secuencias repetidas, emisores de
// partículas, ciclos de AnimationManager). Todas comparten el mismo botón y el mismo estado isAnimating; lo que
// cambia es qué más hay que detener o arrancar además del CSS.

class AnimationToggle {
    constructor(selector = null, animationState = true) {
        this.elements = selector ? document.querySelectorAll(selector) : [];
        this.isAnimating = animationState;
        this.button = document.querySelector('button');
        if (AnimationToggle.prefersReducedMotion()) this._startStill();
    }

    static prefersReducedMotion() {
        return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    // Con «reducir movimiento» la página empieza quieta y se mueve solo si se pulsa «Reanudar». accessibility.css
    // detiene el CSS; esto, lo que mueve el JS (secuencias, emisores y AnimationManager), que antes seguía igual.
    // No usa pause(): congelaría las entradas en su primer cuadro, y las que empiezan invisibles no se verían.
    _startStill() {
        this.isAnimating = false;
        if (this.button) this.button.textContent = 'Reanudar';
    }

    toggle() {
        if (this.isAnimating) {
            this.pause();
        } else {
            this.resume();
        }
    }

    pause() {
        this.elements.forEach(el => {
            el.style.animationPlayState = 'paused';
        });
        // El selector no alcanza a ::before/::after ni a los elementos creados después: los congela esta clase.
        document.body.classList.add('animations-paused');
        this.isAnimating = false;
        if (this.button) this.button.textContent = 'Reanudar';
    }

    resume() {
        this.elements.forEach(el => {
            el.style.animationPlayState = 'running';
        });
        document.body.classList.remove('animations-paused');
        document.documentElement.classList.add('motion-requested');
        this.isAnimating = true;
        if (this.button) this.button.textContent = 'Pausar/Reanudar';
    }
}

// Sequence-based toggle for repeated callbacks
class SequenceToggle extends AnimationToggle {
    constructor(callback, delay = 4000) {
        super();
        this.callback = callback;
        this.delay = delay;
        this.timeoutId = null;
    }

    // toggle() es el de AnimationToggle: llama a pause() o a resume() de esta clase, que ya detienen o
    // reanudan la secuencia. Antes también la reanudaba aquí, y el callback corría dos veces.
    pause() {
        super.pause();
        this._clearTimeout();
    }

    resume() {
        super.resume();
        this.scheduleNext();
    }

    _clearTimeout() {
        if (this.timeoutId) {
            clearTimeout(this.timeoutId);
            this.timeoutId = null;
        }
    }

    scheduleNext() {
        this._clearTimeout();
        this.callback();
        if (this.isAnimating) {
            this.timeoutId = setTimeout(() => this.scheduleNext(), this.delay);
        }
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
