// Dibuja patrones de Patterns (y variantes propias) como elementos SVG: la telaraña radial (AI) y una
// constelación de puntos (sin uso hoy, se conserva por si una animación nueva la necesita).

// SVG pattern generator
const SVGPatterns = {
    createRadialWeb: (container, centerX, centerY, layers, pointsPerLayer) => {
        if (!container) {
            console.error('SVG container is null');
            return [];
        }
        const svg = container;
        const points = [];

        for (let layer = 1; layer <= layers; layer++) {
            const radius = (layer / layers) * 100;
            const layerPoints = [];

            for (let i = 0; i < pointsPerLayer; i++) {
                const angle = (i / pointsPerLayer) * Math.PI * 2;
                const x = centerX + Math.cos(angle) * radius;
                const y = centerY + Math.sin(angle) * radius;
                layerPoints.push({ x, y, angle, radius });

                if (i > 0) {
                    const prev = layerPoints[i - 1];
                    const line = createSVGElement('line', {
                        x1: prev.x, y1: prev.y, x2: x, y2: y,
                        class: 'web-line'
                    });
                    svg.appendChild(line);
                }

                if (i === pointsPerLayer - 1 && pointsPerLayer > 2) {
                    // Cierra el anillo: del último punto al primero.
                    const first = layerPoints[0];
                    svg.appendChild(createSVGElement('line', {
                        x1: x, y1: y, x2: first.x, y2: first.y,
                        class: 'web-line'
                    }));
                }

                if (layer > 1) {
                    const prevRadius = ((layer - 1) / layers) * 100;
                    const radialX = centerX + Math.cos(angle) * prevRadius;
                    const radialY = centerY + Math.sin(angle) * prevRadius;
                    const radial = createSVGElement('line', {
                        x1: radialX, y1: radialY, x2: x, y2: y,
                        class: 'web-line'
                    });
                    svg.appendChild(radial);
                }

                const node = createSVGElement('circle', {
                    cx: x, cy: y, r: 4,
                    class: 'web-node'
                });
                svg.appendChild(node);
            }
            points.push(...layerPoints);
        }
        return points;
    },

    // @deprecated desde 2026-12-25: ninguna animación lo usa; se conserva como referencia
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
