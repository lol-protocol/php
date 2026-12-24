const svg = requireElement('.fractal-svg');

const RAYS = 8;
const MAX_DEPTH = 4;
const FIRST_LENGTH = 70;
const SHRINK = 0.68;
const SPREAD = Math.PI / 7;

// Cada rama se divide en dos más cortas, que empiezan a crecer cuando ella termina.
function growBranch(x, y, angle, length, depth) {
    const { x: dx, y: dy } = Effects.polarToCartesian(length, angle);
    const branch = createSVGElement('line', {
        class: 'ray', pathLength: 1, x1: x, y1: y, x2: x + dx, y2: y + dy, 'stroke-width': MAX_DEPTH - depth + 1
    });
    branch.style.animationDelay = generateCascadeDelay(depth, 0.5);
    svg.appendChild(branch);
    if (depth + 1 === MAX_DEPTH) return;
    for (const side of [-1, 1]) growBranch(x + dx, y + dy, angle + side * SPREAD, length * SHRINK, depth + 1);
}

for (const { angle } of Patterns.createRadial(RAYS, 1)) growBranch(0, 0, angle, FIRST_LENGTH, 0);

const toggle = new AnimationToggle('.ray');
