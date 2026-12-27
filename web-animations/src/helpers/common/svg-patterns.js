// Dibuja patrones de Patterns (y variantes propias) como elementos SVG: la telaraña radial (AI) y una
// constelación de puntos (sin uso hoy, se conserva por si una animación nueva la necesita).

// SVG pattern generator
const SVGPatterns = {
    createRadialWeb: (container, centerX, centerY, layers, pointsPerLayer) => {
        if (!container) {
            console.error('SVG container is null');
            return [];
        }
        const points = [];
        const link = (from, to) => container.appendChild(createSVGElement('line', {
            x1: from.x, y1: from.y, x2: to.x, y2: to.y, class: 'web-line'
        }));

        for (let layer = 1; layer <= layers; layer++) {
            const radius = (layer / layers) * 100;
            const layerPoints = [];

            Patterns.createRadial(pointsPerLayer, radius).forEach(({ angle, x, y }, i) => {
                const point = { x: centerX + x, y: centerY + y, angle, radius };
                layerPoints.push(point);

                if (i > 0) link(layerPoints[i - 1], point);
                // Cierra el anillo: del último punto al primero.
                if (i === pointsPerLayer - 1 && pointsPerLayer > 2) link(point, layerPoints[0]);
                // El radio: desde el mismo ángulo del anillo anterior.
                if (layer > 1) {
                    const inner = Effects.polarToCartesian(((layer - 1) / layers) * 100, angle);
                    link({ x: centerX + inner.x, y: centerY + inner.y }, point);
                }

                container.appendChild(createSVGElement('circle', { cx: point.x, cy: point.y, r: 4, class: 'web-node' }));
            });
            points.push(...layerPoints);
        }
        return points;
    },

    /** @deprecated desde dic 2026: ninguna animación lo usa. */
    createStarPattern: (container, count, radius, color = '#fff') => {
        const points = Patterns.createRadial(count, radius);
        points.forEach(p => {
            const circle = createSVGElement('circle', {
                cx: p.x, cy: p.y, r: 3,
                fill: color,
                class: 'star-point'
            });
            container.appendChild(circle);
        });
        return points;
    }
};
