const spiral = requireElement('.spiral');

const ARMS = 2;
const TURNS = 3;
const RADIUS = 95;
const POINTS_PER_TURN = 40;

// Espiral de Arquímedes: el radio crece lo mismo en cada vuelta.
function spiralPath(startAngle) {
    const total = TURNS * POINTS_PER_TURN;
    const points = Array.from({ length: total + 1 }, (_, i) => {
        const { x, y } = Effects.polarToCartesian(RADIUS * i / total, startAngle + 2 * Math.PI * i / POINTS_PER_TURN);
        return `${x.toFixed(2)},${y.toFixed(2)}`;
    });
    return `M${points.join('L')}`;
}

for (let arm = 0; arm < ARMS; arm++) {
    spiral.appendChild(createSVGElement('path', { class: 'spiral-arm', d: spiralPath(2 * Math.PI * arm / ARMS) }));
}

const toggle = new AnimationToggle('.spiral');
