// Ciclo de animación (requestAnimationFrame) para animaciones con varios objetos de física (B, G): un solo
// bucle que actualiza todos los objetos en cada cuadro, y que en pausa no sigue pidiendo cuadros.

// Animation manager for objects with animation loop
class AnimationManager {
    // La física avanza en pasos de 1/60 s, sea cual sea la pantalla: con un paso por cuadro, a 120 Hz iba al doble.
    static STEP_MS = 1000 / 60;
    static STEP_TOLERANCE_MS = 1;   // los cuadros de 60 Hz no llegan exactos: sin esto, algunos no avanzarían
    static MAX_STEPS = 5;           // al volver de una pestaña oculta no se recupera de golpe todo lo perdido

    constructor(objects = []) {
        this.objects = objects;
        this.isRunning = true;
        this.animationId = null;
        this.isStarted = false;
        this.lastTime = null;
        this.pendingMs = 0;
    }

    start() {
        if (this.isStarted) {
            console.warn('AnimationManager already started');
            return;
        }
        this.isStarted = true;
        this._loop();
    }

    // Un cuadro y el pedido del siguiente. En pausa no se pide ninguno: antes el ciclo seguía corriendo
    // (y despertando a la página 60 veces por segundo) solo para no actualizar nada.
    _loop = (time = null) => {
        if (!this.isRunning) {
            this.animationId = null;
            return;
        }
        for (let steps = this._stepsUntil(time); steps > 0; steps--) this.objects.forEach(obj => obj.update());
        this.animationId = requestAnimationFrame(this._loop);
    };

    // Cuántos pasos tocan en este cuadro. Al arrancar o reanudar (sin hora anterior) es uno.
    _stepsUntil(time) {
        const elapsed = time === null || this.lastTime === null ? AnimationManager.STEP_MS : time - this.lastTime;
        this.lastTime = time;
        this.pendingMs += elapsed;
        const steps = Math.max(0, Math.floor((this.pendingMs + AnimationManager.STEP_TOLERANCE_MS) / AnimationManager.STEP_MS));
        this.pendingMs = steps > AnimationManager.MAX_STEPS ? 0 : this.pendingMs - steps * AnimationManager.STEP_MS;
        return Math.min(steps, AnimationManager.MAX_STEPS);
    }

    _cancelFrame() {
        if (this.animationId) cancelAnimationFrame(this.animationId);
        this.animationId = null;
        this.lastTime = null;
        this.pendingMs = 0;
    }

    stop() {
        this._cancelFrame();
        this.isStarted = false;
    }

    pause() {
        this.isRunning = false;
        this._cancelFrame();
    }

    resume() {
        if (this.isRunning) return;
        this.isRunning = true;
        // Si ya arrancó, retoma el ciclo; si no, start() lo hará.
        if (this.isStarted) this._loop();
    }
}
