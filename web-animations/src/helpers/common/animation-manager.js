// Ciclo de animación (requestAnimationFrame) para animaciones con varios objetos de física (B, G): un solo
// bucle que actualiza todos los objetos en cada cuadro, y que en pausa no sigue pidiendo cuadros.

// Animation manager for objects with animation loop
class AnimationManager {
    constructor(objects = []) {
        this.objects = objects;
        this.isRunning = true;
        this.animationId = null;
        this.isStarted = false;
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
    _loop = () => {
        if (!this.isRunning) {
            this.animationId = null;
            return;
        }
        this.objects.forEach(obj => obj.update());
        this.animationId = requestAnimationFrame(this._loop);
    };

    _cancelFrame() {
        if (this.animationId) cancelAnimationFrame(this.animationId);
        this.animationId = null;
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
