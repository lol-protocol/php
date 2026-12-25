// Alternadores de pausa/reanudación: AnimationToggle, la base. Sus tres variantes (sequence-toggle.js y
// toggle-variants.js) comparten el mismo botón y el mismo estado isAnimating; lo que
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
        this._setLabel('Reanudar');
    }

    _setLabel(text) {
        if (this.button) this.button.textContent = text;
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
        this._setLabel('Reanudar');
    }

    resume() {
        this.elements.forEach(el => {
            el.style.animationPlayState = 'running';
        });
        document.body.classList.remove('animations-paused');
        document.documentElement.classList.add('motion-requested');
        this.isAnimating = true;
        this._setLabel('Pausar/Reanudar');
    }
}
