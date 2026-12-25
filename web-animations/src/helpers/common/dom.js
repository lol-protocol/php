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

// Animación rápida para crear múltiples elementos
function createAnimatedElements(count, className, parentSelector, position = 'absolute') {
    const container = requireElement(parentSelector);
    const elements = [];
    for (let i = 0; i < count; i++) {
        const el = createDiv(className);
        if (position) el.style.position = position;
        container.appendChild(el);
        elements.push(el);
    }
    return elements;
}

// Generador de delays para cascadas
function generateCascadeDelay(index, step = 0.1) {
    return (index * step) + 's';
}

// Para lo que se emite sin parar (ondas, estrellas, arena): se agrega y se borra solo al terminar su animación,
// no con un reloj, que seguiría corriendo en pausa.
function appendUntilAnimationEnds(container, element) {
    element.addEventListener('animationend', () => element.remove());
    container.appendChild(element);
}

// El atributo d de un <path> que une los puntos {x, y}; closed lo cierra.
function svgPath(points, closed = false) {
    return `M${points.map(({ x, y }) => `${x.toFixed(2)},${y.toFixed(2)}`).join('L')}${closed ? 'Z' : ''}`;
}

// Gestión de eventos
// @deprecated desde 2026-12-25: ninguna animación lo usa; se conserva como referencia
function onButtonClick(callback) {
    const button = document.querySelector('button');
    if (button) {
        button.addEventListener('click', callback);
    }
}

// Utilidades de ventana
// @deprecated desde 2026-12-25: ninguna animación lo usa; se conserva como referencia
const ViewportSize = {
    getWidth: () => window.innerWidth,
    getHeight: () => window.innerHeight,
    getCenter: () => ({
        x: window.innerWidth / 2,
        y: window.innerHeight / 2
    })
};
