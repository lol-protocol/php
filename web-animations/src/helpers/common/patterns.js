// Geometría pura de patrones (sin tocar el DOM): puntos de una grilla y puntos distribuidos en círculo.
// Quien dibuja esos puntos (divs o SVG) vive en dom.js / svg-patterns.js.

// Helpers para crear grillas y patrones
const Patterns = {
    // @deprecated desde 2026-12-25: ninguna animación lo usa; se conserva como referencia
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

    createRadial: (count, radius) => {
        const points = [];
        for (let i = 0; i < count; i++) {
            const angle = (i / count) * Math.PI * 2;
            points.push({
                angle,
                x: Math.cos(angle) * radius,
                y: Math.sin(angle) * radius
            });
        }
        return points;
    }
};
