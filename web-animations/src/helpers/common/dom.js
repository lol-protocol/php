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
    const container = document.querySelector(parentSelector);
    if (!container) {
        console.error('Container not found: ' + parentSelector);
        return [];
    }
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

// Gestión de eventos
function onButtonClick(callback) {
    const button = document.querySelector('button');
    if (button) {
        button.addEventListener('click', callback);
    }
}

// Utilidades de ventana
const ViewportSize = {
    getWidth: () => window.innerWidth,
    getHeight: () => window.innerHeight,
    getCenter: () => ({
        x: window.innerWidth / 2,
        y: window.innerHeight / 2
    })
};
