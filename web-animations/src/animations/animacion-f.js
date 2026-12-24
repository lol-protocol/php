const SVG_CENTER = 100;
const POINTS = 72; // cada 5°: así caen justo en los vértices de las tres figuras
const HOLD_STEPS = 60;
const MORPH_STEPS = 60;

// Distancia del centro al borde de un polígono regular en cada ángulo; con el mismo número de puntos se pueden mezclar.
function polygonRadii(sides, radius, firstVertex) {
    const sector = 2 * Math.PI / sides;
    return Array.from({ length: POINTS }, (_, i) => {
        const angle = 2 * Math.PI * i / POINTS - firstVertex;
        const fromVertex = ((angle % sector) + sector) % sector;
        return radius * Math.cos(sector / 2) / Math.cos(fromVertex - sector / 2);
    });
}

const SHAPES = [
    Array(POINTS).fill(80),                // círculo
    polygonRadii(4, 95, Math.PI / 4),
    polygonRadii(3, 95, -Math.PI / 2),
    polygonRadii(6, 85, -Math.PI / 2),
];

class MorphingPolygon {
    constructor(path) {
        this.path = path;
        this.step = 0;
    }

    update() {
        this.step++;
        this.render();
    }

    render() {
        const cycle = HOLD_STEPS + MORPH_STEPS;
        const index = Math.floor(this.step / cycle);
        const progress = Math.max(0, this.step % cycle - HOLD_STEPS) / MORPH_STEPS;
        const eased = (1 - Math.cos(progress * Math.PI)) / 2;
        const from = SHAPES[index % SHAPES.length];
        const to = SHAPES[(index + 1) % SHAPES.length];
        const points = from.map((radius, i) => {
            const { x, y } = Effects.polarToCartesian(radius + (to[i] - radius) * eased, 2 * Math.PI * i / POINTS);
            return `${(SVG_CENTER + x).toFixed(2)},${(SVG_CENTER + y).toFixed(2)}`;
        });
        this.path.setAttribute('d', `M${points.join('L')}Z`);
    }
}

const manager = new AnimationManager([new MorphingPolygon(requireElement('.morph-shape path'))]);
const toggle = new ManagerToggle(manager);
manager.start();
