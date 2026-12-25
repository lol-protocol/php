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
