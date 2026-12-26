// Variantes de AnimationToggle (la de secuencias está en sequence-toggle.js): emisores de partículas y ciclos de AnimationManager.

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
            // Oculta, la página no avanza sus animaciones: lo emitido se amontonaría sin borrarse.
            if (this.isAnimating && !document.hidden) this.emitFn();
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
