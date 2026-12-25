// Utilidades Compartidas
// GENERADO por bin/build-common.js a partir de src/helpers/common/*.js — no editar a mano.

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

// Helpers genéricos de DOM y de ventana: crear elementos (simples o SVG), poblar un contenedor con varios
// de una vez, el delay de una cascada, el click del botón único de cada página, y el tamaño de la ventana.

// El elemento que la animación necesita sí o sí: sin él, la página se detiene con un error claro
function requireElement(selector) {
    const element = document.querySelector(selector);
    if (!element) throw new Error(`Animation setup failed: ${selector} not found`);
    return element;
}

// Crear elementos simples
function createDiv(className, innerHTML = '') {
    const div = document.createElement('div');
    if (className) div.className = className;
    if (innerHTML) div.innerHTML = innerHTML;
    return div;
}

function createSVGElement(tag, attributes = {}) {
    const element = document.createElementNS('http://www.w3.org/2000/svg', tag);
    Object.entries(attributes).forEach(([key, value]) => {
        element.setAttribute(key, value);
    });
    return element;
}

// Animación rápida para crear múltiples elementos. `parent` es un selector o el elemento; con position = null
// los elementos quedan donde los ponga el CSS del contenedor (flex o grid).
function createAnimatedElements(count, className, parent, position = 'absolute') {
    const container = typeof parent === 'string' ? requireElement(parent) : parent;
    const elements = [];
    for (let i = 0; i < count; i++) {
        const el = createDiv(className);
        if (position) el.style.position = position;
        container.appendChild(el);
        elements.push(el);
    }
    return elements;
}

// Para los emisores: agrega un elemento que se borra solo al terminar su animación (en pausa no termina).
function appendTransient(container, element) {
    element.addEventListener('animationend', () => element.remove());
    container.appendChild(element);
}

// Generador de delays para cascadas
function generateCascadeDelay(index, step = 0.1) {
    return (index * step) + 's';
}

// Gestión de eventos
/** @deprecated desde dic 2026: ninguna animación lo usa (el botón lleva onclick). */
function onButtonClick(callback) {
    const button = document.querySelector('button');
    if (button) {
        button.addEventListener('click', callback);
    }
}

// Utilidades de ventana
/** @deprecated desde dic 2026: ninguna animación lo usa. */
const ViewportSize = {
    getWidth: () => window.innerWidth,
    getHeight: () => window.innerHeight,
    getCenter: () => ({
        x: window.innerWidth / 2,
        y: window.innerHeight / 2
    })
};

// Motor de física compartido: gravedad y rebote como funciones puras (Physics), el tamaño de la ventana
// para los objetos que no traen sus propios bordes, y PhysicsObject, la clase base de los elementos que
// caen/rebotan (bolas, partículas, arena) con sus dos modos de rebote.

// Reutilizable para animaciones basadas en física
class Physics {
    static gravity = 0.1;
    static bounce = 0.8;

    static applyGravity(velocity) {
        return velocity + this.gravity;
    }

    static applyBounce(velocity) {
        return -velocity * this.bounce;
    }

    // Refleja lo que atravesó la pared en vez de recortarlo: recortar le quita altura en cada rebote y,
    // con gravedad, los objetos terminan quietos en el piso. Devuelve [posición, velocidad].
    static reflect(pos, vel, min, max) {
        if (pos < min) return [2 * min - pos, Math.abs(vel)];
        if (pos > max) return [2 * max - pos, -Math.abs(vel)];
        return [pos, vel];
    }

    // El tamaño de la ventana, en un solo objeto que se mantiene al día con 'resize'. Los objetos que no traen
    // sus propios bordes lo leen en cada cuadro: guardar window.innerWidth/innerHeight al crearlos los dejaba
    // rebotando contra los bordes viejos (bajo el piso, o fuera de la pared) al cambiar el tamaño de la ventana.
    static viewportBounds() {
        if (!Physics._viewport) {
            const viewport = { width: window.innerWidth, height: window.innerHeight };
            window.addEventListener('resize', () => {
                viewport.width = window.innerWidth;
                viewport.height = window.innerHeight;
            });
            Physics._viewport = viewport;
        }
        return Physics._viewport;
    }
}

// Base class for physics-based objects
class PhysicsObject {
    constructor(element, config = {}) {
        this.element = element;
        // ?? y no ||: un 0 es un valor (bounceCoeff: 0 es «sin rebote»), no un «no me pasaron nada».
        this.x = config.x ?? 0;
        this.y = config.y ?? 0;
        this.vx = config.vx ?? 0;
        this.vy = config.vy ?? 0;
        this.radius = config.radius ?? 10;
        this.bounceCoeff = config.bounceCoeff ?? 0.8;
        this.bounds = config.bounds ?? Physics.viewportBounds();
        // 'clamp': el objeto vuelve al borde y rebota con bounceCoeff (el piso) o invierte la velocidad (las paredes).
        // 'reflect': el objeto sigue el camino que habría hecho si la pared fuera un espejo, sin perder velocidad.
        this.bounceMode = config.bounceMode ?? 'clamp';
    }

    update() {
        this.vy += Physics.gravity;
        this.x += this.vx;
        this.y += this.vy;
        this.checkBounds();
        this.render();
    }

    checkBounds() {
        if (this.bounceMode === 'reflect') {
            [this.x, this.vx] = Physics.reflect(this.x, this.vx, this.radius, this.bounds.width - this.radius);
            [this.y, this.vy] = Physics.reflect(this.y, this.vy, this.radius, this.bounds.height - this.radius);
            return;
        }
        if (this.y + this.radius > this.bounds.height) {
            this.y = this.bounds.height - this.radius;
            this.vy *= -this.bounceCoeff;
        }
        if (this.x < this.radius || this.x + this.radius > this.bounds.width) {
            this.vx *= -1;
            this.x = Math.max(this.radius, Math.min(this.bounds.width - this.radius, this.x));
        }
    }

    // Vuelve a meter el objeto en sus bordes y lo dibuja: en pausa no hay cuadros que lo hagan al cambiar el tamaño.
    keepInside() {
        this.x = Math.max(this.radius, Math.min(this.bounds.width - this.radius, this.x));
        this.y = Math.max(this.radius, Math.min(this.bounds.height - this.radius, this.y));
        this.render();
    }

    render() {
        this.element.style.left = (this.x - this.radius) + 'px';
        this.element.style.top = (this.y - this.radius) + 'px';
    }
}

// Bola que rebota sin perder velocidad dentro de sus bordes, con posición y velocidad al azar (B y la plantilla).
class BouncingBall extends PhysicsObject {
    constructor(element, bounds, radius) {
        super(element, {
            x: Math.random() * (bounds.width - radius * 2) + radius,
            y: Math.random() * (bounds.height - radius * 2) + radius,
            vx: (Math.random() - 0.5) * 4,
            vy: (Math.random() - 0.5) * 4,
            radius,
            bounceCoeff: 1,
            bounceMode: 'reflect',
            bounds
        });
        this.render();
    }
}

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

// Paleta de colores compartida, generadores de transform CSS y helpers de azar para efectos (posición,
// delay y duración al azar, coordenadas polares).

// Utilidades para manejo de colores
const Colors = {
    RED: { main: '#ff6b6b', accent: '#ee5a6f' },
    TEAL: { main: '#4ecdc4', accent: '#44a0a0' },
    YELLOW: { main: '#ffd93d', dark: '#f8b500' },
    GREEN: { main: '#6bcf7f', dark: '#00aa88' },
    PURPLE: { main: '#c44569', dark: '#667eea' }
};

// Helpers para posicionamiento y transformaciones
/** @deprecated desde dic 2026: las animaciones escriben sus transform en CSS. */
const Transform = {
    rotate: (angle) => `rotate(${angle}deg)`,
    scale: (factor) => `scale(${factor})`,
    translate: (x, y) => `translate(${x}px, ${y}px)`,
    rotateX: (angle) => `rotateX(${angle}deg)`,
    rotateY: (angle) => `rotateY(${angle}deg)`,
    rotateZ: (angle) => `rotateZ(${angle}deg)`,
    skew: (x, y) => `skew(${x}deg, ${y}deg)`,
    matrix3d: (...values) => `matrix3d(${values.join(',')})`,
    perspective: (value) => `perspective(${value}px)`
};

// Helpers para crear efectos comunes
const Effects = {
    randomPosition: (maxX, maxY) => ({
        x: Math.random() * maxX,
        y: Math.random() * maxY
    }),
    randomBetween: (min, max) => Math.random() * (max - min) + min,
    /** @deprecated desde dic 2026: era igual a randomDuration; usa randomBetween. */
    randomDelay: (min = 0, max = 1) => Effects.randomBetween(min, max),
    /** @deprecated desde dic 2026: era igual a randomDelay; usa randomBetween. */
    randomDuration: (min = 1, max = 3) => Effects.randomBetween(min, max),
    polarToCartesian: (radius, angle) => ({
        x: Math.cos(angle) * radius,
        y: Math.sin(angle) * radius
    })
};

// Geometría pura de patrones (sin tocar el DOM): puntos de una grilla y puntos distribuidos en círculo.
// Quien dibuja esos puntos (divs o SVG) vive en dom.js / svg-patterns.js.

// Helpers para crear grillas y patrones
const Patterns = {
    /** @deprecated desde dic 2026: ninguna animación lo usa. */
    createGrid: (rows, cols, width, height) => {
        const cells = [];
        const cellWidth = width / cols;
        const cellHeight = height / rows;
        for (let r = 0; r < rows; r++) {
            for (let c = 0; c < cols; c++) {
                cells.push({
                    x: c * cellWidth,
                    y: r * cellHeight,
                    width: cellWidth,
                    height: cellHeight
                });
            }
        }
        return cells;
    },

    // El atributo `d` de un camino SVG que une los puntos {x, y}, corridos en (centerX, centerY).
    toPath: (points, centerX = 0, centerY = 0) =>
        'M' + points.map(({ x, y }) => `${(centerX + x).toFixed(2)},${(centerY + y).toFixed(2)}`).join('L'),

    createRadial: (count, radius) => {
        const points = [];
        for (let i = 0; i < count; i++) {
            const angle = (i / count) * Math.PI * 2;
            points.push({ angle, ...Effects.polarToCartesian(radius, angle) });
        }
        return points;
    }
};

// Dibuja patrones de Patterns (y variantes propias) como elementos SVG: la telaraña radial (AI) y una
// constelación de puntos (sin uso hoy, se conserva por si una animación nueva la necesita).

// SVG pattern generator
const SVGPatterns = {
    createRadialWeb: (container, centerX, centerY, layers, pointsPerLayer) => {
        if (!container) {
            console.error('SVG container is null');
            return [];
        }
        const svg = container;
        const points = [];

        for (let layer = 1; layer <= layers; layer++) {
            const radius = (layer / layers) * 100;
            const layerPoints = [];

            const ring = Patterns.createRadial(pointsPerLayer, radius);
            for (let i = 0; i < pointsPerLayer; i++) {
                const { angle } = ring[i];
                const x = centerX + ring[i].x;
                const y = centerY + ring[i].y;
                layerPoints.push({ x, y, angle, radius });

                if (i > 0) {
                    const prev = layerPoints[i - 1];
                    const line = createSVGElement('line', {
                        x1: prev.x, y1: prev.y, x2: x, y2: y,
                        class: 'web-line'
                    });
                    svg.appendChild(line);
                }

                if (i === pointsPerLayer - 1 && pointsPerLayer > 2) {
                    // Cierra el anillo: del último punto al primero.
                    const first = layerPoints[0];
                    svg.appendChild(createSVGElement('line', {
                        x1: x, y1: y, x2: first.x, y2: first.y,
                        class: 'web-line'
                    }));
                }

                if (layer > 1) {
                    const prevRadius = ((layer - 1) / layers) * 100;
                    const radialX = centerX + Math.cos(angle) * prevRadius;
                    const radialY = centerY + Math.sin(angle) * prevRadius;
                    const radial = createSVGElement('line', {
                        x1: radialX, y1: radialY, x2: x, y2: y,
                        class: 'web-line'
                    });
                    svg.appendChild(radial);
                }

                const node = createSVGElement('circle', {
                    cx: x, cy: y, r: 4,
                    class: 'web-node'
                });
                svg.appendChild(node);
            }
            points.push(...layerPoints);
        }
        return points;
    },

    /** @deprecated desde dic 2026: ninguna animación lo usa. */
    createStarPattern: (container, count, radius, color = '#fff') => {
        const points = Patterns.createRadial(count, radius);
        points.forEach(p => {
            const circle = createSVGElement('circle', {
                cx: p.x, cy: p.y, r: 3,
                fill: color,
                class: 'star-point'
            });
            container.appendChild(circle);
        });
        return points;
    }
};

// Engranajes SVG que encajan (T y AB): el dibujo de una rueda dentada y un tren de ruedas en el que cada una mueve
// a la siguiente, en sentido contrario y más rápido cuantos menos dientes tiene.

const Gears = {
    // Contorno de una rueda centrada en 0,0. toothSize es el módulo: radio = dientes × toothSize / 2.
    createPath: (teeth, toothSize) => {
        const radius = teeth * toothSize / 2;
        const toothAngle = 2 * Math.PI / teeth;
        const corners = [[-0.3, -1.1], [-0.11, 0.8], [0.11, 0.8], [0.3, -1.1]]; // [ángulo, altura] de un diente
        const points = Array.from({ length: teeth }, (_, tooth) => corners.map(([angle, height]) =>
            Effects.polarToCartesian(radius + height * toothSize, (tooth + angle) * toothAngle))).flat();
        const hole = radius * 0.3;
        return `${Patterns.toPath(points)}Z M${hole},0 A${hole},${hole} 0 1 0 ${-hole},0 A${hole},${hole} 0 1 0 ${hole},0Z`;
    },

    // gears: [{ teeth, angle }]. La primera se centra en start; angle dice hacia dónde queda cada una de la anterior.
    createTrain: (svg, { start, toothSize, secondsPerTooth, gears }) => {
        let previous = null;
        return gears.map(({ teeth, angle = 0 }, i) => {
            const direction = angle * Math.PI / 180;
            const gear = { teeth, ...start, phase: 0 };
            if (previous) {
                const offset = Effects.polarToCartesian((previous.teeth + teeth) * toothSize / 2, direction);
                gear.x = previous.x + offset.x;
                gear.y = previous.y + offset.y;
                // Donde se tocan, a un diente de la anterior le toca un hueco de esta (medio diente de diferencia).
                const turn = 2 * Math.PI;
                const previousTooth = previous.teeth * (direction - previous.phase) / turn;
                gear.phase = direction + Math.PI - turn * (0.5 - previousTooth) / teeth;
            }
            const place = createSVGElement('g', { transform: `translate(${gear.x} ${gear.y}) rotate(${gear.phase * 180 / Math.PI})` });
            const wheel = createSVGElement('path', { class: 'gear', d: Gears.createPath(teeth, toothSize) });
            wheel.style.animationDuration = `${teeth * secondsPerTooth}s`;
            wheel.style.animationDirection = i % 2 ? 'reverse' : 'normal';
            place.appendChild(wheel);
            svg.appendChild(place);
            previous = gear;
            return wheel;
        });
    }
};
