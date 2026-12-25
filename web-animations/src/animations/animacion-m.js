const container = requireElement('#gridContainer');

const COLUMNS = 10;
const ROWS = 6;

// CSS (grid-template-columns: repeat(10, ...)) ubica los puntos por orden de aparición: basta con
// agregarlos de a uno, fila por fila. El delay sigue la diagonal (fila + columna), para la ola.
createAnimatedElements(ROWS * COLUMNS, 'dot', container, null).forEach((dot, i) => {
    dot.style.animationDelay = generateCascadeDelay(Math.floor(i / COLUMNS) + i % COLUMNS);
});

const toggle = new AnimationToggle('.dot');
