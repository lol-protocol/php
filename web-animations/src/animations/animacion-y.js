const container = requireElement('#hexContainer');

const RINGS = 2;
const SPACING = 18; // % entre los centros de dos hexágonos vecinos

// Panal: cada fila va corrida medio hexágono respecto de la anterior. El anillo da el retraso: la ola sale del centro.
for (let row = -RINGS; row <= RINGS; row++) {
    for (let column = -RINGS; column <= RINGS; column++) {
        const ring = Math.max(Math.abs(row), Math.abs(column), Math.abs(row + column));
        if (ring > RINGS) continue;
        const hexagon = createDiv('hexagon');
        hexagon.style.left = 50 + SPACING * (column + row / 2) + '%';
        hexagon.style.top = 50 + SPACING * row * Math.sqrt(3) / 2 + '%';
        hexagon.style.animationDelay = generateCascadeDelay(ring, 0.4);
        container.appendChild(hexagon);
    }
}

const toggle = new AnimationToggle('.hexagon');
