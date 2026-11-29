const container = document.getElementById('gridContainer');

if (!container) {
    console.error('Grid container not found');
    throw new Error('Animation setup failed: #gridContainer not found');
}

const COLUMNS = 10;
const ROWS = 6;

// CSS (grid-template-columns: repeat(10, ...)) ubica los puntos por orden de aparición: basta con
// agregarlos de a uno, fila por fila. El delay sigue la diagonal (fila + columna), para la ola.
for (let r = 0; r < ROWS; r++) {
    for (let c = 0; c < COLUMNS; c++) {
        const dot = createDiv('dot');
        dot.style.animationDelay = generateCascadeDelay(r + c, ROWS + COLUMNS, 0.1);
        container.appendChild(dot);
    }
}

const toggle = new AnimationToggle('.dot');
