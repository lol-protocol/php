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
